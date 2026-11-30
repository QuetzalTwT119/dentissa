{{-- Renglón de la Bandeja. El mensaje guardado conserva la fecha de cuando pasó; la cita pudo moverse después. --}}
@php
    $persona = $notificacion->persona();
    $tratamiento = $notificacion->cita?->tratamiento?->nombre;
    $sinLeer = $notificacion->leida_en === null;
    $porAtender = $notificacion->requiereAccion();
    [$textoAccion, $urlAccion] = $notificacion->accionPrincipal();
    $boton = 'inline-flex min-h-11 items-center justify-center rounded-full px-4 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400';
    $claro = $boton.' border border-line bg-white text-ink-soft hover:border-peach-300 hover:text-ink';
@endphp
<article class="relative flex gap-3.5 p-4 sm:p-5 {{ $sinLeer ? 'bg-brand-50/40' : '' }}" data-bandeja-aviso="{{ $notificacion->id }}">
    @if ($sinLeer)
        <span class="absolute inset-y-0 left-0 w-1 bg-brand-600" aria-hidden="true"></span>
    @endif
    @include('notificaciones.partials.figura')
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-baseline justify-between gap-x-3">
            <h3 class="min-w-0 break-words font-semibold text-ink">{{ $persona ?? $notificacion->titulo }}</h3>
            <time class="text-xs text-muted" datetime="{{ $notificacion->created_at->toIso8601String() }}" title="{{ $notificacion->created_at->translatedFormat('l d F Y, H:i') }}">{{ $notificacion->created_at->diffForHumans() }}</time>
        </div>
        @if ($persona)
            <p class="text-sm font-medium text-ink-soft">{{ $notificacion->titulo }}</p>
        @endif
        @if ($tratamiento)
            <p class="text-sm text-ink-soft">{{ $tratamiento }}</p>
        @endif
        <p class="mt-0.5 break-words text-sm text-muted">{{ $notificacion->mensaje }}
            @if ($sinLeer)
                <span class="sr-only">Sin leer.</span>
            @endif
        </p>
        <span @class([
            'mt-2 inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold',
            'border-rose-200 bg-rose-50 text-rose-700' => $notificacion->esPrioritaria(),
            'border-line bg-cream text-ink-soft' => ! $notificacion->esPrioritaria(),
        ])>{{ $notificacion->etiquetaEvento() }}</span>
        <div class="mt-3 flex flex-wrap gap-2">
            @if ($notificacion->accionLlevaAOtraPantalla())
                <a href="{{ $urlAccion }}" class="{{ $porAtender ? $boton.' bg-brand-600 text-white hover:bg-brand-700' : $claro }}">{{ $textoAccion }}</a>
            @endif
            @if ($porAtender && ($telefono = $notificacion->telefonoPaciente()))
                <a href="tel:{{ $telefono }}" class="{{ $claro }}">Llamar<span class="sr-only"> a {{ $persona }}</span></a>
            @endif
            @if ($porAtender)
                <form method="POST" action="{{ route('notificaciones.atendida', $notificacion) }}" data-confirmar="Saldrá de «Por atender» en tu cuenta." data-confirmar-titulo="¿Ya lo atendiste?" data-confirmar-boton="Sí, ya lo atendí" data-confirmar-tono="normal">
                    @csrf
                    @method('PATCH')
                    <button class="{{ $claro }}">Ya lo atendí</button>
                </form>
            @endif
            <form method="POST" action="{{ route($sinLeer ? 'notificaciones.leida' : 'notificaciones.pendiente', $notificacion) }}" data-confirmar="{{ $sinLeer ? 'Puedes regresarlo a no leído cuando quieras.' : 'Volverá a aparecer en «Sin leer».' }}" data-confirmar-titulo="{{ $sinLeer ? '¿Marcar como leído?' : '¿Marcar como no leído?' }}" data-confirmar-boton="Sí, marcar" data-confirmar-tono="normal">
                @csrf
                @method('PATCH')
                <button class="{{ $claro }}">{{ $sinLeer ? 'Marcar leído' : 'Marcar no leído' }}</button>
            </form>
        </div>
    </div>
</article>
