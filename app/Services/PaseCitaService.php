<?php

namespace App\Services;

use App\Enums\EstadoCita;
use App\Models\Cita;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\URL;

/**
 * Pase de entrada del paciente (30/11/2026): el QR con el que abre la puerta
 * el día de su cita.
 *
 * No se guarda nada: el código lleva el número de cita y una firma HMAC hecha
 * con APP_KEY, que solo conoce el servidor. Como la firma incluye la fecha y
 * la hora, al mover la cita el código anterior deja de servir.
 */
class PaseCitaService
{
    public const PREFIJO = 'DENTISSA-CITA:';

    /** Desde cuántos minutos antes de la cita abre la puerta. */
    public const MINUTOS_ANTES = 30;

    private const ESTADOS = [EstadoCita::Agendada, EstadoCita::Confirmada, EstadoCita::EnCurso];

    public function codigo(Cita $cita): string
    {
        return self::PREFIJO.$cita->id.':'.$this->firma($cita);
    }

    /** La cita sigue en pie y no ha terminado: tiene sentido mostrar su QR. */
    public function vigente(Cita $cita): bool
    {
        return $cita->estado === EstadoCita::EnCurso
            || (in_array($cita->estado, self::ESTADOS, true) && $cita->fin()->isFuture());
    }

    public function png(Cita $cita): string
    {
        return (new Writer(new GDLibRenderer(480, 4)))->writeString($this->codigo($cita));
    }

    /** Página con el QR. El enlace firmado es la llave del paciente. */
    public function url(Cita $cita): string
    {
        return $this->urlFirmada('citas.pase.show', $cita);
    }

    /** Imagen del QR: Meta la descarga para ponerla en el mensaje. */
    public function urlImagen(Cita $cita): string
    {
        return $this->urlFirmada('citas.pase.imagen', $cita);
    }

    /** @return array{cita: ?Cita, error: ?string} */
    public function validar(string $codigo): array
    {
        $rechazo = fn (string $error) => ['cita' => null, 'error' => $error];

        if (! preg_match('/^'.self::PREFIJO.'(\d{1,18}):([a-f0-9]{40})$/D', $codigo, $partes)) {
            return $rechazo('Este código QR no es válido.');
        }

        $cita = Cita::with('paciente')->find((int) $partes[1]);

        // Cita inexistente y firma incorrecta responden igual: no se puede
        // averiguar qué números de cita existen.
        if (! $cita?->paciente || ! hash_equals($this->firma($cita), $partes[2])) {
            return $rechazo('Este código QR no es válido.');
        }

        if (! in_array($cita->estado, self::ESTADOS, true)) {
            return $rechazo('Esta cita ya no está activa.');
        }

        $abre = $cita->fecha_hora->copy()->subMinutes(self::MINUTOS_ANTES);

        if (now()->lt($abre)) {
            return $rechazo('El pase abre la puerta desde el '.$abre->locale('es')->translatedFormat('j \d\e F, H:i').'.');
        }

        // Una cita en curso puede alargarse, pero el pase no abre otro día.
        $vencido = $cita->estado === EstadoCita::EnCurso
            ? ! $cita->fecha_hora->isToday()
            : $cita->fin()->isPast();

        return $vencido ? $rechazo('El horario de esta cita ya terminó.') : ['cita' => $cita, 'error' => null];
    }

    private function firma(Cita $cita): string
    {
        return substr(hash_hmac('sha256', "pase-cita|{$cita->id}|{$cita->fecha_hora->timestamp}", (string) config('app.key')), 0, 40);
    }

    private function urlFirmada(string $ruta, Cita $cita): string
    {
        return URL::temporarySignedRoute($ruta, $cita->fecha_hora->copy()->addDay(), ['cita' => $cita->id]);
    }
}
