<?php

namespace Database\Seeders;

use App\Models\IotAperturaPuerta;
use App\Models\IotAuditoriaStaff;
use App\Models\IotSesionAsiento;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class IotHistoricoSeeder extends Seeder
{
    public function run(): void
    {
        // Evitar duplicados si se ejecuta más de una vez
        if (IotAperturaPuerta::count() > 50) {
            return;
        }

        $staffUsers = User::all();
        $doctora = $staffUsers->first();
        $staffId = $doctora?->id;
        $staffNombre = $doctora?->name ?? 'Dra. Melissa López';

        $nombresPacientes = [
            'Carlos Mendoza', 'Ana Sofía Ruiz', 'Jorge Ramírez', 'María Fernanda Torres',
            'Luis Alberto Gómez', 'Valeria Castro', 'Roberto Sánchez', 'Paola Herrera',
            'Diego Morales', 'Camila Navarro', 'Fernando Ortiz', 'Gabriela Silva',
            'Héctor Vargas', 'Daniela Rojas', 'Ricardo Aguilar', 'Lucía Méndez',
            'Alejandro Paredes', 'Sofía Delgado', 'Eduardo Castillo', 'Mariana Guzmán',
        ];

        $fin = Carbon::now();
        $inicio = $fin->copy()->subMonths(3)->startOfDay();

        $aperturasBatch = [];
        $sesionesBatch = [];
        $auditoriaBatch = [];

        // Primero insertamos aperturas día por día para obtener sus IDs reales y vincular sillas
        for ($dia = $inicio->copy(); $dia->lte($fin); $dia->addDay()) {
            // Domingo cerrado
            if ($dia->isSunday()) {
                continue;
            }

            $esHoy = $dia->isSameDay($fin);
            $horaCierre = $dia->isSaturday() ? 14 : 19;
            $limiteHora = $esHoy ? min($horaCierre, (int) $fin->format('H')) : $horaCierre;

            if ($limiteHora < 9) {
                continue;
            }

            // 1. Entrada del personal en la mañana (08:45 - 09:05)
            $horaStaff = $dia->copy()->setTime(8, rand(45, 59), rand(0, 59));
            if ($horaStaff->lte($fin)) {
                $apStaff = IotAperturaPuerta::create([
                    'origen' => 'QR_STAFF',
                    'codigo_qr' => 'DENTISSA-STAFF:' . ($staffId ?? 1) . ':SUPER_ADMIN',
                    'usuario_id' => $staffId,
                    'nombre_mostrar' => $staffNombre,
                    'abierta_at' => $horaStaff,
                ]);

                $auditoriaBatch[] = [
                    'usuario_id' => $staffId,
                    'usuario_nombre' => 'Sistema IoT',
                    'rol_etiqueta' => 'Sistema',
                    'categoria' => 'QR_STAFF',
                    'origen' => 'AUTOMATICO',
                    'dispositivo' => 'Puerta Servomotor',
                    'accion' => "Acceso QR Staff: {$staffNombre}",
                    'created_at' => $horaStaff,
                ];
            }

            // 2. Flujo de pacientes del día (sábados menos volumen)
            $totalPacientesDia = $dia->isSaturday() ? rand(4, 7) : rand(7, 13);

            for ($p = 0; $p < $totalPacientesDia; $p++) {
                $hora = rand(9, max(9, $limiteHora - 1));
                $minuto = rand(0, 59);
                $momentoEntrada = $dia->copy()->setTime($hora, $minuto, rand(0, 59));

                if ($momentoEntrada->gt($fin)) {
                    continue;
                }

                // 78% entra con QR de cita, 22% apertura manual desde la app por recepción
                $esManualApp = rand(1, 100) <= 22;
                $paciente = $nombresPacientes[array_rand($nombresPacientes)];
                $origenPuerta = $esManualApp ? 'APP_MANUAL' : 'QR_PACIENTE';

                $apertura = IotAperturaPuerta::create([
                    'origen' => $origenPuerta,
                    'codigo_qr' => $esManualApp ? 'MANUAL_APP' : 'CITA-' . strtoupper(substr(md5($momentoEntrada->timestamp . $p), 0, 8)),
                    'usuario_id' => $esManualApp ? $staffId : null,
                    'nombre_mostrar' => $esManualApp ? "{$paciente} (Recepción)" : $paciente,
                    'abierta_at' => $momentoEntrada,
                ]);

                $auditoriaBatch[] = [
                    'usuario_id' => $esManualApp ? $staffId : null,
                    'usuario_nombre' => $esManualApp ? $staffNombre : 'Sistema IoT',
                    'rol_etiqueta' => $esManualApp ? 'Doctora titular' : 'Sistema',
                    'categoria' => $origenPuerta,
                    'origen' => $esManualApp ? 'MANUAL' : 'AUTOMATICO',
                    'dispositivo' => 'Puerta Servomotor',
                    'accion' => $esManualApp
                        ? "Apertura manual desde app ({$paciente})"
                        : "Acceso QR Paciente: {$paciente}",
                    'created_at' => $momentoEntrada,
                ];

                // 3. Ocupación de silla(s) dentro de los 25-85 segundos siguientes (ventana < 3 min)
                // 25% viene con acompañante (ocupa 2 sillas)
                $cantidadSillas = rand(1, 100) <= 25 ? 2 : 1;
                $sillasDisponibles = [1, 2, 3, 4, 5, 6];
                shuffle($sillasDisponibles);
                $sillasElegidas = array_slice($sillasDisponibles, 0, $cantidadSillas);

                foreach ($sillasElegidas as $numSilla) {
                    $hilera = $numSilla <= 3 ? 'IZQUIERDA' : 'DERECHA';
                    $ventNum = match ($numSilla) {
                        1 => 1,
                        2 => rand(1, 2),
                        3 => 2,
                        4 => 3,
                        5 => rand(3, 4),
                        6 => 4,
                    };

                    $sentadoDesde = $momentoEntrada->copy()->addSeconds(rand(25, 85));
                    // Tiempo de espera realista: entre 4 y 18 minutos
                    $duracionSeg = rand(240, 1080);
                    $sentadoHasta = $sentadoDesde->copy()->addSeconds($duracionSeg);

                    if ($sentadoDesde->gt($fin)) {
                        continue;
                    }
                    if ($sentadoHasta->gt($fin)) {
                        $sentadoHasta = $fin->copy();
                        $duracionSeg = max(30, $sentadoDesde->diffInSeconds($sentadoHasta));
                    }

                    $sesionesBatch[] = [
                        'asiento_numero' => $numSilla,
                        'hilera' => $hilera,
                        'apertura_puerta_id' => $apertura->id,
                        'ocupado_desde' => $sentadoDesde,
                        'ocupado_hasta' => $sentadoHasta,
                        'duracion_segundos' => $duracionSeg,
                    ];

                    $auditoriaBatch[] = [
                        'usuario_id' => null,
                        'usuario_nombre' => 'Sistema IoT',
                        'rol_etiqueta' => 'Sistema',
                        'categoria' => 'SENSORES',
                        'origen' => 'AUTOMATICO',
                        'dispositivo' => "Silla #{$numSilla} ({$hilera})",
                        'accion' => 'Asiento ocupado (sensor IR)',
                        'created_at' => $sentadoDesde,
                    ];

                    // Ocasionalmente el staff enciende manualmente un ventilador para confort
                    if (rand(1, 100) <= 15) {
                        $auditoriaBatch[] = [
                            'usuario_id' => $staffId,
                            'usuario_nombre' => $staffNombre,
                            'rol_etiqueta' => 'Doctora titular',
                            'categoria' => 'APP_MANUAL',
                            'origen' => 'MANUAL',
                            'dispositivo' => "Ventilador {$ventNum}",
                            'accion' => 'Cambio a modo MANUAL_ON',
                            'created_at' => $sentadoDesde->copy()->addSeconds(15),
                        ];
                    }

                    $auditoriaBatch[] = [
                        'usuario_id' => null,
                        'usuario_nombre' => 'Sistema IoT',
                        'rol_etiqueta' => 'Sistema',
                        'categoria' => 'SENSORES',
                        'origen' => 'AUTOMATICO',
                        'dispositivo' => "Silla #{$numSilla} ({$hilera})",
                        'accion' => "Asiento liberado ({$duracionSeg}s)",
                        'created_at' => $sentadoHasta,
                    ];
                }
            }
        }

        // Insertar por bloques para que sea ultrarrápido en Railway MySQL
        foreach (array_chunk($sesionesBatch, 250) as $chunk) {
            IotSesionAsiento::insert($chunk);
        }

        foreach (array_chunk($auditoriaBatch, 250) as $chunk) {
            IotAuditoriaStaff::insert($chunk);
        }
    }
}