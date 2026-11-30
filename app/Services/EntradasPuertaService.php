<?php

namespace App\Services;

use App\Models\IotAperturaPuerta;
use App\Models\IotAuditoriaStaff;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Aperturas de la puerta: las guarda y las resume para la app (30/11/2026).
 *
 * La app consulta el resumen cada segundo, así que se sirve desde la caché y
 * se recalcula solo cuando alguien entra.
 */
class EntradasPuertaService
{
    private const ACCIONES = [
        'QR_PACIENTE' => 'Entrada con el QR de su cita',
        'QR_STAFF' => 'Entrada con QR del personal',
        'APP_MANUAL' => 'Puerta abierta desde la app',
    ];

    public function registrar(string $origen, string $nombre, ?User $usuario = null, ?string $codigo = null): void
    {
        $nombre = mb_substr($nombre, 0, 120);

        IotAperturaPuerta::create([
            'origen' => $origen,
            'codigo_qr' => $codigo,
            'usuario_id' => $usuario?->id,
            'nombre_mostrar' => $nombre,
            'abierta_at' => now(),
        ]);
        IotAuditoriaStaff::create([
            'usuario_id' => $usuario?->id,
            'usuario_nombre' => $nombre,
            'rol_etiqueta' => $origen === 'QR_PACIENTE' ? 'Paciente' : 'Personal',
            'categoria' => $origen,
            'origen' => $origen === 'APP_MANUAL' ? 'MANUAL' : 'AUTOMATICO',
            'dispositivo' => 'Puerta principal',
            'accion' => self::ACCIONES[$origen],
            'created_at' => now(),
        ]);

        Cache::forget($this->clave());
    }

    /** @return array<string, mixed> */
    public function resumenHoy(): array
    {
        return Cache::remember($this->clave(), now()->addMinutes(5), function (): array {
            $hoy = IotAperturaPuerta::whereBetween('abierta_at', [now()->startOfDay(), now()->endOfDay()]);
            $totales = (clone $hoy)->selectRaw('origen, count(*) as total')->groupBy('origen')->pluck('total', 'origen');

            return [
                'entradas_qr_paciente_hoy' => (int) ($totales['QR_PACIENTE'] ?? 0),
                'entradas_qr_staff_hoy' => (int) ($totales['QR_STAFF'] ?? 0),
                'aperturas_manual_app_hoy' => (int) ($totales['APP_MANUAL'] ?? 0),
                'ultimas_entradas' => $hoy->latest('id')->take(5)->get()->map(fn (IotAperturaPuerta $apertura) => [
                    'id' => $apertura->id,
                    'nombre' => $apertura->nombre_mostrar,
                    'origen' => $apertura->origen,
                    'hora' => $apertura->abierta_at->toIso8601String(),
                ])->all(),
            ];
        });
    }

    private function clave(): string
    {
        return 'iot_entradas_'.now()->toDateString();
    }
}
