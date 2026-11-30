<?php

namespace App\Mail;

use App\Models\Cita;
use App\Services\PaseCitaService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Respaldo por correo cuando WhatsApp no está configurado o Meta rechaza el
 * envío. Ver App\Services\NotificacionService.
 */
class CitaNotificacion extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $titulo,
        public string $mensaje,
        /** Con cita, el correo incluye su pase de entrada (QR). */
        public ?Cita $cita = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->titulo,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.cita-notificacion',
            text: 'emails.cita-notificacion-texto',
        );
    }

    /**
     * El QR va también como archivo adjunto: en «no deseado» Gmail no muestra
     * las imágenes, pero el adjunto sí se puede abrir.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $pases = app(PaseCitaService::class);

        return $this->cita && $pases->vigente($this->cita)
            ? [Attachment::fromData(fn () => $pases->png($this->cita), 'codigo-qr-dentissa.png')->withMime('image/png')]
            : [];
    }
}
