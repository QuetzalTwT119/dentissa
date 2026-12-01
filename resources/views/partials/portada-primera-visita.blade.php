{{--
    "Tu primera visita" (24/11/2026): el proceso en 3 pasos, tal como funciona el
    sistema (agenda en línea → confirmación y recordatorio por WhatsApp →
    historia clínica en la consulta). Idea tomada de los sitios de referencia.
    01/12/2026 (dirección "Retrato"): el título dice qué es; sin etiqueta con
    rayita ni iconos en cuadritos. Cada paso con su número, en tarjeta rosa muy
    claro sobre blanco (ritmo de color de la portada).
--}}
@php
    $pasos = [
        [
            'titulo' => 'Elige tu horario',
            'texto' => 'Escoge el tratamiento, el día y la hora en línea. Si prefieres, llámanos y lo agendamos contigo.',
        ],
        [
            'titulo' => 'Recibe la confirmación',
            'texto' => 'Te llega por WhatsApp. Antes de tu cita te recordamos y ahí mismo puedes confirmar, cancelar o cambiar el día.',
        ],
        [
            'titulo' => 'Te esperamos',
            'texto' => 'En tu primera visita llenamos juntos tu historia clínica y te explicamos tu diagnóstico con calma, sin presión.',
        ],
    ];
@endphp
<section id="primera-visita" aria-labelledby="titulo-primera-visita" class="bg-white" data-primera-visita>
<div class="mx-auto max-w-7xl 2xl:max-w-[88rem] px-4 py-20 sm:px-6 lg:px-8 lg:py-28">
    <h2 id="titulo-primera-visita" class="text-4xl text-tinta sm:text-5xl">Tu primera visita</h2>
    <p class="mt-4 max-w-2xl text-lg text-ink-soft">Tres pasos, de agendar a sentarte en el sillón.</p>

    <ol class="mt-10 grid gap-5 md:grid-cols-3">
        @foreach ($pasos as $paso)
            <li class="flex flex-col rounded-2xl border border-line bg-brand-50 p-6 sm:p-7">
                <span class="text-sm font-semibold text-brand-700">Paso {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                <h3 class="mt-2 text-2xl text-tinta">{{ $paso['titulo'] }}</h3>
                <p class="mt-3 text-base text-ink-soft">{{ $paso['texto'] }}</p>
            </li>
        @endforeach
    </ol>
</div>
</section>
