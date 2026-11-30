<x-app-layout>
    <x-slot name="header">
        <x-admin.header
            badge="Centro de actividad"
            title="Notificaciones"
            :subtitle="$haySistema ? 'Lo que pasó en las citas y en el sistema.' : 'Lo que pasó en las citas.'"
        >
            <x-slot:actions>
                <div class="flex flex-wrap items-center gap-2.5">
                    <button type="button" data-notification-sound-toggle data-label-on="Silenciar sonido" data-label-off="Activar sonido" aria-pressed="false" class="inline-flex items-center gap-2 min-h-11 rounded-full border border-line bg-white px-4 py-2.5 text-sm font-semibold text-ink shadow-2xs transition hover:border-peach-300 hover:bg-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400" aria-label="Activar sonido de notificaciones" title="Activar sonido de notificaciones">
                        <svg class="h-4 w-4 text-muted" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5 6 9H3v6h3l5 4V5Zm4.5 3.5a5 5 0 0 1 0 7m3-10a9 9 0 0 1 0 13" />
                        </svg>
                        <span data-notification-sound-label>Activar sonido</span>
                    </button>

                    @if ($noLeidas > 0)
                        <form method="POST" action="{{ route('notificaciones.leidas') }}" data-confirmar="Todas quedarán como leídas. Lo que está por atender sigue ahí." data-confirmar-titulo="¿Marcar todas como leídas?" data-confirmar-boton="Sí, marcar todas" data-confirmar-tono="normal">
                            @csrf
                            @method('PATCH')
                            <x-primary-button>Marcar todas como leídas</x-primary-button>
                        </form>
                    @endif
                </div>
            </x-slot:actions>
        </x-admin.header>
    </x-slot>

    <div class="panel-pagina py-8 sm:py-10">
        <div class="panel-contenido mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{--
                Bandeja (30/11/2026, elegida por el usuario en prototipos): fichas en vez
                de las tarjetas de cifras y del menú. "Por atender" = pide acción y
                significa lo mismo que en la campana; "Sin leer" = no se ha abierto.
            --}}
            @php
                $fichas = ['todas' => ['Todas', 0], 'por_atender' => ['Por atender', $porAtender], 'pendientes' => ['Sin leer', $noLeidas], 'citas' => ['Citas', 0]];
                if ($haySistema) {
                    $fichas['sistema'] = ['Sistema', 0];
                }
                $vacio = ['por_atender' => 'No hay nada por atender', 'pendientes' => 'No tienes avisos sin leer'][$estadoActual] ?? 'No hay avisos con este filtro';
            @endphp
            <nav aria-label="Filtrar notificaciones" class="-mx-4 flex gap-2 overflow-x-auto px-4 py-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden sm:mx-0 sm:flex-wrap sm:px-0" data-bandeja-filtros>
                @foreach ($fichas as $valor => [$texto, $cuenta])
                    <a href="{{ route('notificaciones.index', array_filter(['estado' => $valor === 'todas' ? null : $valor, 'per_page' => request('per_page')])) }}"
                       @if ($estadoActual === $valor) aria-current="page" @endif
                       @class([
                           'inline-flex min-h-11 shrink-0 items-center gap-2 rounded-full border px-4 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400',
                           'border-ink bg-ink text-white' => $estadoActual === $valor,
                           'border-line bg-white text-ink-soft hover:border-peach-300 hover:text-ink' => $estadoActual !== $valor,
                       ])>
                        {{ $texto }}
                        @if ($cuenta)
                            <span class="rounded-full bg-brand-100 px-2 py-0.5 text-xs text-brand-800">{{ $cuenta }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>

            <section class="lista-panel space-y-6" aria-label="Lista de notificaciones" aria-live="polite">
                @forelse ($gruposNotificaciones as $nombreGrupo => $grupo)
                    <div class="space-y-3" data-bandeja-grupo="{{ $nombreGrupo }}">
                        <div class="flex items-center gap-3 px-1">
                            <h2 class="font-sans text-xs font-semibold uppercase tracking-label {{ $nombreGrupo === 'Por atender' ? 'text-amber-800' : 'text-muted' }}">{{ $nombreGrupo }}</h2>
                            <span class="h-px flex-1 bg-line"></span>
                        </div>
                        <div class="divide-y divide-line/70 overflow-hidden rounded-3xl border bg-white shadow-soft {{ $nombreGrupo === 'Por atender' ? 'border-amber-200' : 'border-line' }}">
                            @foreach ($grupo as $notificacion)
                                @include('notificaciones.partials.aviso-bandeja')
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="rounded-3xl border border-sage-100 bg-sage-50 px-6 py-12 text-center">
                        <p class="font-semibold text-ink">{{ $total === 0 ? 'Todo está al día' : $vacio }}</p>
                        <p class="mt-1 text-sm text-ink-soft">Los avisos nuevos aparecerán aquí.</p>
                    </div>
                @endforelse
                <x-pagination-summary :items="$notificaciones" label="notificaciones" :integrated="false" />
                <x-pagination-summary :items="$notificaciones" label="notificaciones" :integrated="false" posicion="abajo" />
            </section>
        </div>
    </div>
</x-app-layout>
