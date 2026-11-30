{{-- Avatar del paciente (o marco del sistema) con su insignia. Lo comparten la campana y la Bandeja. --}}
@php
    [$icono, $tono] = $notificacion->insignia();
    $persona = $notificacion->persona();
    $iconos = [
        'calendario' => '<path d="M8 3v3m8-3v3M4.5 9.5h15M6.5 5h11a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2h-11a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z"/>',
        'palomita' => '<path d="M5.5 12.5l4 4 9-9"/>',
        'tache' => '<path d="M7 7l10 10M17 7 7 17"/>',
        'ciclo' => '<path d="M17.5 9.2A6 6 0 0 0 6.6 9M6.5 14.8A6 6 0 0 0 17.4 15M6.4 5.8V9h3.2M17.6 18.2V15h-3.2"/>',
        'alerta' => '<path d="M12 8.5v5M12 17h.01M10.3 4.6 3.4 16.6a2 2 0 0 0 1.7 3h13.8a2 2 0 0 0 1.7-3L13.7 4.6a2 2 0 0 0-3.4 0z"/>',
        'nube' => '<path d="M7 18.5a4 4 0 0 1-.6-7.96A5.5 5.5 0 0 1 17 9.2a4.7 4.7 0 0 1 .3 9.3H7z"/>',
    ];
    $svg = fn (string $clase) => '<svg class="'.$clase.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$iconos[$icono].'</svg>';
    $figura = $persona
        ? '<span class="aviso-avatar avatar-tono-'.$notificacion->tonoAvatar().'" aria-hidden="true">'.e($notificacion->iniciales()).'<span class="aviso-insignia aviso-tono-'.$tono.'">'.$svg('h-3 w-3').'</span></span>'
        : '<span class="aviso-sistema aviso-tono-'.$tono.'" aria-hidden="true">'.$svg('h-5 w-5').'</span>';
@endphp
{!! $figura !!}
