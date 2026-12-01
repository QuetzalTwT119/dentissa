{{--
    Casos antes / después (24/11/2026). Se capturan en Contenido → Casos: la
    primera foto subida es "Antes" y la segunda "Después". Antes la portada los
    recibía pero no los mostraba. Solo aparecen los casos activos con foto.
--}}
@php
    $casosConFoto = ($casos ?? collect())
        ->map(fn ($caso) => [$caso, $caso->imagenes->sortBy([['orden', 'asc'], ['id', 'asc']])->values()])
        ->filter(fn ($par) => $par[1]->isNotEmpty())
        ->take(3);
@endphp
@if ($casosConFoto->isNotEmpty())
    {{-- 01/12/2026 (dirección "Retrato"): sin etiqueta con rayita ni sombra; título en la grotesca. --}}
    <section id="casos" aria-labelledby="titulo-casos" class="mx-auto max-w-7xl 2xl:max-w-[88rem] px-4 py-20 sm:px-6 lg:px-8 lg:py-28" data-casos>
        <div class="max-w-2xl">
            <h2 id="titulo-casos" class="text-4xl text-tinta sm:text-5xl">Casos antes y después</h2>
            <p class="mt-4 text-lg text-ink-soft">Tratamientos de pacientes del consultorio, publicados con su autorización.</p>
        </div>

        <div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($casosConFoto as [$caso, $fotos])
                <article class="flex flex-col overflow-hidden rounded-2xl border border-line bg-white" data-caso>
                    <div @class(['grid gap-px bg-line', 'grid-cols-2' => $fotos->count() > 1])>
                        @foreach ($fotos->take(2) as $foto)
                            <figure class="relative aspect-[4/5] bg-shell">
                                <img src="{{ asset('storage/'.$foto->url) }}" alt="{{ $caso->titulo }}{{ $fotos->count() > 1 ? ($loop->first ? ' — antes' : ' — después') : '' }}"
                                     class="absolute inset-0 h-full w-full object-cover" loading="lazy">
                                @if ($fotos->count() > 1)
                                    <figcaption class="absolute left-2 top-2 rounded-full bg-white/90 px-2.5 py-1 text-xs font-semibold text-ink">{{ $loop->first ? 'Antes' : 'Después' }}</figcaption>
                                @endif
                            </figure>
                        @endforeach
                    </div>
                    <div class="flex flex-1 flex-col gap-2 p-5">
                        <h3 class="text-2xl text-tinta [overflow-wrap:anywhere]">{{ $caso->titulo }}</h3>
                        @if (filled($caso->descripcion))
                            <p class="text-base text-ink-soft">{{ $caso->descripcion }}</p>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endif
