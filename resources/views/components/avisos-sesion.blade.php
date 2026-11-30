{{--
    Aviso del resultado de una acción, para TODO el panel (rediseño 30/11/2026, H-119).

    - Arriba al centro, justo bajo el menú: donde la persona ya está mirando.
    - Éxito: se va solo a los 7 s; se detiene con el puntero o el teclado encima.
    - Error: se queda hasta cerrarlo, porque pide que la persona haga algo.
    - session('aviso_detalle'): segundo renglón opcional (por ejemplo, de quién es la cita).
    El globo de una notificación nueva se acomoda debajo (app.js, showNotificationToast).
--}}
@php
    $avisos = array_filter([
        'success' => session('success'),
        'error' => session('error'),
    ]);
    $detalle = session('aviso_detalle');
@endphp

@if ($avisos)
    <div data-avisos-sesion class="pointer-events-none fixed inset-x-4 top-[calc(env(safe-area-inset-top)+4.75rem)] z-50 mx-auto flex max-w-md flex-col gap-2">
        @foreach ($avisos as $tipo => $mensaje)
            @php $exito = $tipo === 'success'; @endphp
            <div x-data="{ visible: true, restante: 7000, pausa: false }"
                 @if ($exito)
                     x-init="let antes = Date.now(); const reloj = setInterval(() => { const ahora = Date.now(); if (! pausa) restante -= ahora - antes; antes = ahora; if (restante <= 0 || ! visible) { visible = false; clearInterval(reloj); } }, 100)"
                     x-on:mouseenter="pausa = true" x-on:mouseleave="pausa = false"
                     x-on:focusin="pausa = true" x-on:focusout="pausa = false"
                 @endif
                 x-show="visible"
                 x-transition:leave="transition ease-in duration-150 motion-reduce:transition-none"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 role="{{ $exito ? 'status' : 'alert' }}"
                 class="aviso-sesion pointer-events-auto relative flex items-start gap-3.5 overflow-hidden rounded-3xl border bg-white p-4 pr-14 shadow-lift {{ $exito ? 'border-line' : 'border-rose-200' }}"
                 data-aviso-sesion="{{ $tipo }}">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl {{ $exito ? 'bg-brand-600 text-white' : 'bg-rose-50 text-rose-700' }}" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="{{ $exito ? 'M5 13l4 4L19 7' : 'M12 8v5m0 3.5h.01' }}" />
                    </svg>
                </span>
                <div class="min-w-0 flex-1 self-center">
                    <p class="break-words text-callout font-semibold leading-snug text-ink">{{ $mensaje }}</p>
                    @if ($exito && $detalle)
                        <p class="mt-0.5 break-words text-sm text-ink-soft">{{ $detalle }}</p>
                    @endif
                </div>
                <button type="button" x-on:click="visible = false"
                        class="absolute right-1.5 top-1.5 inline-flex h-11 w-11 items-center justify-center rounded-full text-muted transition hover:bg-shell hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400"
                        aria-label="Cerrar aviso">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"/></svg>
                </button>
                @if ($exito)
                    <span class="absolute inset-x-0 bottom-0 h-1 origin-left bg-brand-200 motion-reduce:hidden" x-bind:style="`transform: scaleX(${Math.max(0, restante) / 7000})`" aria-hidden="true"></span>
                @endif
            </div>
        @endforeach
    </div>
@endif
