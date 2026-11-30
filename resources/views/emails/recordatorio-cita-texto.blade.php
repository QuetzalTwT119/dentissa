{!! $titulo !!}

{!! $mensaje !!}

Sí, asistiré: {!! $enlaces['confirmar'] !!}
Reagendar: {!! $enlaces['reagendar'] !!}
Cancelar: {!! $enlaces['cancelar'] !!}
@if ($cita && app(\App\Services\PaseCitaService::class)->vigente($cita))

TU PASE DE ENTRADA
Abre el archivo adjunto codigo-qr-dentissa.png y muéstralo en la puerta desde {{ \App\Services\PaseCitaService::MINUTOS_ANTES }} minutos antes de tu cita. Es personal: no lo compartas.
@endif

Melissa López N. - Odontología Integral
Teléfono: {{ config('dentissa.contacto.telefono') }}
