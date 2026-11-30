{{-- Pase de entrada. La imagen va incrustada en el correo (CID): Gmail bloquea
     las imágenes data: y así el QR se ve aunque el paciente no tenga señal. --}}
@inject('pases', 'App\Services\PaseCitaService')
@if ($cita && $pases->vigente($cita))
    <tr>
        <td align="center" style="padding:0 32px 28px;">
            <p style="margin:0 0 12px; color:#111827; font-size:15px; font-weight:bold;">Tu pase de entrada</p>
            <img src="{{ isset($message) ? $message->embedData($pases->png($cita), 'pase-dentissa.png', 'image/png') : $pases->urlImagen($cita) }}" width="220" height="220" alt="Código QR para entrar al consultorio" style="display:block; border:1px solid #ece0da; border-radius:12px;">
            <p style="margin:12px 0; color:#5c4e52; font-size:13px; line-height:1.5;">Muéstralo en la puerta desde {{ $pases::MINUTOS_ANTES }} minutos antes de tu cita. Es personal: no lo compartas.</p>
            <a href="{{ $pases->url($cita) }}" style="color:#a12a54; font-size:13px; font-weight:bold;">Abrir mi pase en el celular</a>
        </td>
    </tr>
@endif
