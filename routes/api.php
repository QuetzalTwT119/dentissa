<?php

use App\Http\Controllers\Api\AppAuthController;
use App\Services\EntradasPuertaService;
use App\Services\PaseCitaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

/*
| API de la app móvil del personal y del ESP32 de la sala de espera.
| 26/11/2026: protegida (antes cualquiera podía abrir la puerta):
| - app: «Authorization: Bearer <token>» del login (middleware app.token);
| - ESP32: «X-Dispositivo-Clave» = DENTISSA_IOT_CLAVE (middleware iot.dispositivo);
| - login: máximo 5 intentos por minuto (throttle:app-login).
*/

Route::post('/app/login', [AppAuthController::class, 'login'])->middleware('throttle:app-login');
Route::post('/app/logout', [AppAuthController::class, 'logout'])->middleware('app.token');

// Rutas que usa el ESP32 (clave del dispositivo).
Route::prefix('iot')->middleware('iot.dispositivo')->group(function () {

    // 1. El ESP32 envía el estado físico de los 6 sensores IR, 4 ventiladores y luces
    Route::post('/estado', function (Request $request) {
        Cache::put('esp32_en_linea', true, now()->addSeconds(15));

        Cache::put('iot_asientos', $request->input('asientos', []), now()->addHours(12));

        if ($request->has('ventiladores')) {
            $prevVents = Cache::get('iot_ventiladores_estado', []);
            $nuevosVents = $request->input('ventiladores', []);

            if (is_array($nuevosVents)) {
                foreach ($nuevosVents as $nv) {
                    $num = (int) ($nv['numero'] ?? 0);
                    if ($num < 1 || $num > 4) continue;
                    $encendidoNuevo = (bool) ($nv['encendido'] ?? false);
                    $modoNuevo = (string) ($nv['modo'] ?? 'AUTO');
                    $prev = collect($prevVents)->firstWhere('numero', $num);

                    if ($prev !== null && (bool) ($prev['encendido'] ?? false) !== $encendidoNuevo && $modoNuevo === 'AUTO') {
                        \App\Models\IotAuditoriaStaff::create([
                            'usuario_nombre' => 'Sistema IoT',
                            'rol_etiqueta' => 'Sistema',
                            'categoria' => 'SENSORES',
                            'origen' => 'AUTOMATICO',
                            'dispositivo' => "Ventilador {$num}",
                            'accion' => $encendidoNuevo
                                ? 'Ventilador encendido (automático por sensor IR)'
                                : 'Ventilador apagado (sin presencia IR)',
                        ]);
                    }
                }
            }

            Cache::put('iot_ventiladores_estado', $nuevosVents, now()->addHours(12));
        }

        if ($request->has('luces')) {
            Cache::put('iot_luces', $request->input('luces'), now()->addHours(12));
        }

        return response()->json(['ok' => true]);
    });

    // 4. El ESP32 consulta órdenes de puerta, luces y ventiladores
    Route::get('/comandos', function () {
        $abrirPuerta = (bool) Cache::pull('iot_abrir_puerta', false);
        $ventiladores = Cache::get('iot_comandos_ventiladores', []);
        $luces = Cache::get('iot_luces', ['modo' => 'AUTO', 'encendido' => false]);

        return response()->json([
            'abrir_puerta' => $abrirPuerta,
            'luces' => $luces,
            'ventiladores' => $ventiladores,
        ]);
    });
});

// Rutas que usa la app (token del personal).
Route::prefix('iot')->middleware('app.token')->group(function () {

    // 2. La app Ionic consulta el estado actual del consultorio (100% desde Cache)
    Route::get('/estado', function () {
        $asientosCache = Cache::get('iot_asientos', []);
        $asientos = [];

        for ($i = 1; $i <= 6; $i++) {
            $remoto = collect($asientosCache)->firstWhere('numero', $i);
            $ocupado = (bool) ($remoto['ocupado'] ?? false);
            $asientos[] = [
                'numero' => $i,
                'ocupado' => $ocupado,
                'vecesUsado' => $ocupado ? 1 : 0,
            ];
        }

        return response()->json([
            ...app(EntradasPuertaService::class)->resumenHoy(),
            'esp32_en_linea' => Cache::has('esp32_en_linea'),
            'asientos' => $asientos,
            'ventiladores' => Cache::get('iot_ventiladores_estado', []),
            'luces' => Cache::get('iot_luces', ['modo' => 'AUTO', 'encendido' => false]),
        ]);
    });

    // 3. Ionic envía control manual para LED o Ventiladores
    Route::post('/actuadores', function (Request $request) {
        $dispositivo = (string) $request->input('dispositivo', '');
        $modo = (string) $request->input('modo', 'AUTO');
        $encendido = (bool) $request->input('encendido', false);

        if ($dispositivo === 'LUCES') {
            Cache::put('iot_luces', ['modo' => $modo, 'encendido' => $encendido], now()->addHours(12));
        }

        if ($request->has('ventiladores')) {
            Cache::put('iot_comandos_ventiladores', $request->input('ventiladores'), now()->addHours(12));
        }

        if (str_starts_with($dispositivo, 'VENTILADOR_')) {
            $num = (int) str_replace('VENTILADOR_', '', $dispositivo);
            $user = $request->user();
            $nombreOperador = trim(($user->nombre ?? 'Personal') . ' ' . ($user->apellido ?? ''));
            $rolEtiqueta = match ($user->rol ?? '') {
                'super_admin' => 'Doctora titular',
                'doctor' => 'Doctor',
                'asistente' => 'Asistente',
                default => 'Personal',
            };

            $accion = $modo === 'AUTO'
                ? 'Retorno a modo AUTO'
                : ($encendido ? 'Ventilador encendido desde la app' : 'Ventilador apagado desde la app');

            \App\Models\IotAuditoriaStaff::create([
                'usuario_nombre' => $nombreOperador ?: 'Personal',
                'rol_etiqueta' => $rolEtiqueta,
                'categoria' => $modo === 'AUTO' ? 'SENSORES' : 'APP_MANUAL',
                'origen' => $modo === 'AUTO' ? 'AUTOMATICO' : 'MANUAL',
                'dispositivo' => $num > 0 ? "Ventilador {$num}" : $dispositivo,
                'accion' => $accion,
            ]);
        }

        return response()->json(['ok' => true]);
    });

    // 5. Ionic solicita abrir la puerta principal (Servo MG995)
    Route::post('/puerta/abrir', function (Request $request) {
        $codigoQr = trim((string) $request->input('codigo_qr', ''));

        if ($codigoQr === '') {
            return response()->json([
                'ok' => false,
                'mensaje' => 'Código QR vacío.',
            ], 422);
        }

        $nombreAcceso = trim(($request->user()->nombre ?? 'Personal') . ' ' . ($request->user()->apellido ?? ''));
        $tipoAcceso = 'PERSONAL';

        // Validación estricta para credenciales dinámicas del personal
        if (str_starts_with($codigoQr, 'DENTISSA-STAFF:')) {
            $partes = explode(':', $codigoQr);
            if (count($partes) !== 5 || ! ctype_digit($partes[1]) || ! ctype_digit($partes[3])) {
                return response()->json([
                    'ok' => false,
                    'mensaje' => 'Formato de credencial QR inválido.',
                ], 422);
            }

            $uid = (int) $partes[1];
            $ventanaMinuto = (int) $partes[3];
            $firmaRecibida = strtoupper($partes[4]);

            // Cálculo idéntico al del frontend (entero sin signo de 32 bits en hex)
            $hash32 = (($uid * 7919) + ($ventanaMinuto * 104729)) & 0xFFFFFFFF;
            $firmaEsperada = str_pad(strtoupper(dechex($hash32)), 8, '0', STR_PAD_LEFT);

            if (! hash_equals($firmaEsperada, $firmaRecibida)) {
                Log::warning('IoT: firma QR inválida', ['codigo' => $codigoQr, 'escaner_uid' => $request->user()->id]);
                return response()->json([
                    'ok' => false,
                    'mensaje' => 'Firma de credencial QR no válida.',
                ], 422);
            }

            $minutoActual = intdiv(time(), 60);
            if (abs($minutoActual - $ventanaMinuto) > 1) {
                Log::warning('IoT: QR expirado rechazado', ['codigo' => $codigoQr, 'escaner_uid' => $request->user()->id]);
                return response()->json([
                    'ok' => false,
                    'mensaje' => 'Código QR expirado. Genera uno nuevo.',
                ], 422);
            }

            // Bloqueo anti-replay: cada QR dinámico solo puede usarse 1 vez
            $llaveUsoUnico = "iot_qr_usado:{$uid}:{$ventanaMinuto}:{$firmaRecibida}";
            if (! Cache::add($llaveUsoUnico, true, now()->addMinutes(3))) {
                Log::warning('IoT: intento de reutilizar QR ya escaneado', ['codigo' => $codigoQr]);
                return response()->json([
                    'ok' => false,
                    'mensaje' => 'Este código QR ya fue utilizado. Espera al siguiente código.',
                ], 422);
            }

            $usuarioQr = \App\Models\User::find($uid);
            if (! $usuarioQr || ! $usuarioQr->activo) {
                return response()->json([
                    'ok' => false,
                    'mensaje' => 'El usuario de esta credencial no existe o está inactivo.',
                ], 403);
            }

            $nombreAcceso = trim($usuarioQr->nombre . ' ' . ($usuarioQr->apellido ?? ''));
        } elseif (str_starts_with($codigoQr, PaseCitaService::PREFIJO)) {
            // Pase del paciente: lo valida el servidor con su firma secreta.
            ['cita' => $cita, 'error' => $error] = app(PaseCitaService::class)->validar($codigoQr);

            if (! $cita) {
                Log::warning('IoT: pase de paciente rechazado', ['motivo' => $error, 'escaner_uid' => $request->user()->id]);

                return response()->json(['ok' => false, 'mensaje' => $error], 422);
            }

            // La cámara lee el mismo código varias veces por segundo.
            if (! Cache::add("iot_pase_leido:{$cita->id}", true, now()->addSeconds(10))) {
                return response()->json(['ok' => false, 'mensaje' => 'Este pase se acaba de leer. Espera unos segundos.'], 422);
            }

            $nombreAcceso = trim($cita->paciente->nombre.' '.($cita->paciente->apellido ?? ''));
            $tipoAcceso = 'PACIENTE';

            // Nunca se guarda ni se registra la firma: con ella se abre la puerta.
            $codigoQr = PaseCitaService::PREFIJO.$cita->id;
        } elseif ($codigoQr !== 'MANUAL_APP') {
            return response()->json([
                'ok' => false,
                'mensaje' => 'Código QR no reconocido por el sistema.',
            ], 422);
        }

        Log::info('IoT: puerta abierta', [
            'operador_id' => $request->user()->id,
            'acceso' => $nombreAcceso,
            'codigo' => $codigoQr,
        ]);

        // Toda apertura queda guardada: de aquí salen los avisos de la app, las
        // estadísticas y la bitácora (30/11/2026; antes solo la del paciente).
        app(EntradasPuertaService::class)->registrar(
            $codigoQr === 'MANUAL_APP' ? 'APP_MANUAL' : ($tipoAcceso === 'PACIENTE' ? 'QR_PACIENTE' : 'QR_STAFF'),
            $nombreAcceso,
            $usuarioQr ?? ($codigoQr === 'MANUAL_APP' ? $request->user() : null),
            $tipoAcceso === 'PACIENTE' ? $codigoQr : null,
        );

        Cache::put('iot_abrir_puerta', true, now()->addSeconds(15));
        Cache::put('iot_luces', ['modo' => 'MANUAL_ON', 'encendido' => true], now()->addHours(12));

        return response()->json([
            'ok' => true,
            'nombre' => $nombreAcceso,
            'tipo' => $tipoAcceso,
            'mensaje' => "Puerta abierta para {$nombreAcceso}",
        ]);
    });

    // 6. Estadísticas reales desde MySQL (iot_sesiones_asiento + iot_aperturas_puerta)
    Route::get('/estadisticas', function (Request $request) {
        $periodo = $request->query('periodo', 'hoy');
        $mes = (int) $request->query('mes', now()->month);
        $anio = (int) $request->query('anio', now()->year);

        [$inicio, $fin] = match ($periodo) {
            'semana' => [now()->subDays(6)->startOfDay(), now()->endOfDay()],
            'mes' => [
                \Carbon\Carbon::create($anio, max(1, min(12, $mes)), 1)->startOfMonth(),
                \Carbon\Carbon::create($anio, max(1, min(12, $mes)), 1)->endOfMonth(),
            ],
            'anio' => [
                \Carbon\Carbon::create($anio, 1, 1)->startOfYear(),
                \Carbon\Carbon::create($anio, 12, 31)->endOfYear(),
            ],
            default => [now()->startOfDay(), now()->endOfDay()],
        };

        $sesiones = \App\Models\IotSesionAsiento::whereBetween('ocupado_desde', [$inicio, $fin])->get();
        $aperturas = \App\Models\IotAperturaPuerta::whereBetween('abierta_at', [$inicio, $fin])->get();

        $totalUsos = $sesiones->count();
        $asientos = [];

        for ($num = 1; $num <= 6; $num++) {
            $delAsiento = $sesiones->where('asiento_numero', $num);
            $veces = $delAsiento->count();
            $segundos = (int) $delAsiento->sum('duracion_segundos');
            $ocupadoAhora = $delAsiento->whereNull('ocupado_hasta')->isNotEmpty();

            $asientos[] = [
                'numero' => $num,
                'hilera' => $num <= 3 ? 'IZQUIERDA' : 'DERECHA',
                'veces_usado' => $veces,
                'tiempo_total_segundos' => $segundos,
                'porcentaje_uso' => $totalUsos > 0 ? (int) round(($veces / $totalUsos) * 100) : 0,
                'ocupado_ahora' => $ocupadoAhora,
            ];
        }

        $qrPacientes = $aperturas->where('origen', 'QR_PACIENTE')->count();
        $qrStaff = $aperturas->where('origen', 'QR_STAFF')->count();
        $manualApp = $aperturas->where('origen', 'APP_MANUAL')->count();

        $pacientesIngresados = $qrPacientes + $manualApp;
        $sillasVinculadas = $sesiones
            ->whereNotNull('apertura_puerta_id')
            ->unique(fn ($s) => $s->apertura_puerta_id . '-' . $s->asiento_numero)
            ->count();

        return response()->json([
            'periodo' => $periodo,
            'mes' => $mes,
            'anio' => $anio,
            'asientos' => $asientos,
            'resumen' => [
                'qr_pacientes' => $qrPacientes,
                'qr_staff' => $qrStaff,
                'manual_app' => $manualApp,
                'sillas_por_ingreso' => $pacientesIngresados > 0
                    ? round($sillasVinculadas / $pacientesIngresados, 2)
                    : 0,
            ],
        ]);
    });

    // 7. Bitácora de auditoría real desde MySQL (iot_auditoria_staff)
    Route::get('/auditoria', function (Request $request) {
        $limite = min(300, max(20, (int) $request->query('limit', 150)));
        $logs = \App\Models\IotAuditoriaStaff::orderByDesc('created_at')
            ->limit($limite)
            ->get()
            ->map(fn ($item) => [
                'id' => (string) $item->id,
                'usuarioNombre' => $item->usuario_nombre,
                'rol_etiqueta' => $item->rol_etiqueta,
                'categoria' => $item->categoria,
                'origen' => $item->origen,
                'dispositivo' => $item->dispositivo,
                'accion' => $item->accion,
                'fechaHora' => $item->created_at?->toIso8601String(),
            ]);

        return response()->json(['auditoria' => $logs]);
    });
});
