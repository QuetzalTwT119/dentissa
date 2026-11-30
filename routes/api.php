<?php

use App\Http\Controllers\Api\AppAuthController;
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
            Cache::put('iot_ventiladores_estado', $request->input('ventiladores'), now()->addHours(12));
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
            'esp32_en_linea' => Cache::has('esp32_en_linea'),
            'asientos' => $asientos,
            'ventiladores' => Cache::get('iot_ventiladores_estado', []),
            'luces' => Cache::get('iot_luces', ['modo' => 'AUTO', 'encendido' => false]),
        ]);
    });

    // 3. Ionic envía control manual para LED o Ventiladores
    Route::post('/actuadores', function (Request $request) {
        $dispositivo = $request->input('dispositivo');
        $modo = $request->input('modo', 'AUTO');
        $encendido = (bool) $request->input('encendido', false);

        if ($dispositivo === 'LUCES') {
            Cache::put('iot_luces', ['modo' => $modo, 'encendido' => $encendido], now()->addHours(12));
        }

        if ($request->has('ventiladores')) {
            Cache::put('iot_comandos_ventiladores', $request->input('ventiladores'), now()->addHours(12));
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
        } elseif ($codigoQr !== 'MANUAL_APP') {
            // Si en el futuro agregas QR de pacientes con cita, aquí se validan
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

        Cache::put('iot_abrir_puerta', true, now()->addSeconds(15));
        Cache::put('iot_luces', ['modo' => 'MANUAL_ON', 'encendido' => true], now()->addHours(12));

        return response()->json([
            'ok' => true,
            'nombre' => $nombreAcceso,
            'tipo' => $tipoAcceso,
            'mensaje' => "Puerta abierta para {$nombreAcceso}",
        ]);
    });

    // 6. Estadísticas en vacío mientras estamos en fase de pruebas de hardware
    Route::get('/estadisticas', function (Request $request) {
        return response()->json([
            'periodo' => $request->query('periodo', 'hoy'),
            'mes' => (int) $request->query('mes', now()->month),
            'anio' => (int) $request->query('anio', now()->year),
            'asientos' => [],
        ]);
    });
});

Route::post('/iot/seed-historico', function (\Illuminate\Http\Request $request) {
    if ($request->header('X-Seed-Key') !== 'dentissa-seed-2026') {
        return response()->json(['ok' => false, 'error' => 'Clave inválida'], 401);
    }

    try {
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        (new \Database\Seeders\IotHistoricoSeeder())->run();

        return response()->json([
            'ok' => true,
            'aperturas' => \App\Models\IotAperturaPuerta::count(),
            'sesiones' => \App\Models\IotSesionAsiento::count(),
            'auditoria' => \App\Models\IotAuditoriaStaff::count(),
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'ok' => false,
            'error' => $e->getMessage(),
            'linea' => $e->getFile() . ':' . $e->getLine(),
        ], 500);
    }
});