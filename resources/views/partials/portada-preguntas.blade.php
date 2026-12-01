{{--
    Preguntas frecuentes (24/11/2026): las de Contenido → Preguntas frecuentes
    (activas, en su orden). Antes solo las usaba el asistente; la portada las
    recibía pero no las mostraba. Acordeón nativo (<details>): funciona sin
    JavaScript y con teclado.
--}}
@if (($faqs ?? collect())->isNotEmpty())
    {{-- 01/12/2026 (dirección "Retrato"): título directo, sin etiqueta con rayita ni verde salvia. --}}
    <section id="preguntas" aria-labelledby="titulo-preguntas" class="mx-auto max-w-7xl 2xl:max-w-[88rem] px-4 pt-20 sm:px-6 lg:px-8 lg:pt-28" data-preguntas>
        <div class="grid gap-10 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-16">
            {{-- 27/11/2026: en escritorio el título se queda a la vista mientras bajan las
                 preguntas (antes quedaba un hueco grande a la izquierda) y lleva los dos
                 caminos de ayuda como botones, no solo como texto. --}}
            {{-- 01/12/2026 (casos extremos): 2 columnas 5:7 con un solo espacio (antes 12 columnas con 11
                 espacios en rem: con letra grande sumaban más que el ancho y las preguntas se salían). --}}
            <div class="min-w-0">
                <div class="lg:sticky lg:top-28" data-preguntas-encabezado>
                    <h2 id="titulo-preguntas" class="text-4xl text-tinta sm:text-5xl">Preguntas frecuentes</h2>
                    <p class="mt-4 text-lg text-ink-soft">¿No encuentras la tuya? Escríbenos por WhatsApp o pregúntale al asistente.</p>
                    <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                        <a href="https://wa.me/{{ preg_replace('/\D/', '', $contacto['whatsapp']) }}?text={{ rawurlencode('Hola, tengo una duda sobre el consultorio.') }}" target="_blank" rel="noopener noreferrer"
                           class="p-boton" data-preguntas-whatsapp>
                            Escribir por WhatsApp
                            <span class="sr-only">(se abre en otra pestaña)</span>
                        </a>
                        <button type="button" x-data x-on:click="$dispatch('abrir-asistente')"
                                class="p-boton p-boton--borde text-tinta" data-preguntas-asistente>
                            Preguntar al asistente
                        </button>
                    </div>
                </div>
            </div>
            {{-- 27/11/2026: cada pregunta en su tarjeta redondeada (antes una lista con líneas),
                 más fácil de distinguir y de tocar en el celular. --}}
            <div class="min-w-0 space-y-3">
                @foreach ($faqs as $faq)
                    <details class="group rounded-2xl border border-line bg-white shadow-2xs transition-colors open:border-brand-200 open:bg-brand-50/40 hover:border-field" data-pregunta>
                        <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 rounded-2xl px-5 py-4 text-left text-lg font-semibold text-tinta transition-colors hover:text-brand-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 [&::-webkit-details-marker]:hidden">
                            <span class="min-w-0 [overflow-wrap:anywhere]">{{ $faq->pregunta }}</span>
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-600 transition-colors group-open:bg-brand-600 group-open:text-white" aria-hidden="true">
                                <svg class="h-4 w-4 transition-transform duration-200 group-open:rotate-45 motion-reduce:transition-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 5v14m7-7H5"/></svg>
                            </span>
                        </summary>
                        <p class="px-5 pb-5 pr-14 text-base text-ink-soft [overflow-wrap:anywhere]">{{ $faq->respuesta }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
@endif
