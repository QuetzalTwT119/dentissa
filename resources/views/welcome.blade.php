<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    {{-- 01/12/2026 (mobile-native): la barra de estado toma el color de lo que está arriba:
         la barra de promoción si la hay, si no el encabezado blanco (antes la crema vieja). --}}
    <meta name="theme-color" content="{{ ($ofertaBarra ?? null) ? '#a12a54' : '#ffffff' }}">
    @include('partials.favicon')
    <title>Dentissa — Odontología Integral | Dra. Melissa López N.</title>
    @include('partials.meta-compartir')

    <!-- Tipografía local (01/12/2026, dirección "Retrato"): Schibsted Grotesk para todo;
         Fraunces itálica solo en la firma del logotipo. -->
    <link rel="preload" href="/fonts/schibsted-grotesk-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/schibsted-grotesk-latin-800-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/fraunces-latin-500-italic.woff2" as="font" type="font/woff2" crossorigin>

    <!-- Tailwind CSS y Scripts -->
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <style>
        html {
            scroll-padding-top: 5.5rem;
        }
        #inicio, #servicios, #nosotros, #galeria, #promociones, #casos, #testimonios, #primera-visita, #preguntas, #ubicacion, #contacto {
            scroll-margin-top: 5.5rem;
        }
        .landing-nav-link[aria-current="location"] {
            color: #a12a54;
        }
        .landing-nav-link[aria-current="location"]::after {
            transform: scaleX(1);
        }
        .landing-mobile-nav-link[aria-current="location"] {
            color: #a12a54;
            background-color: #fdf1f4;
        }
    </style>
</head>
<body @class(['portada bg-white font-portada text-tinta antialiased', 'con-barra' => $ofertaBarra ?? null])>
    {{-- 27/11/2026: un solo botón flotante; WhatsApp y llamar van en su menú. --}}
    <x-asistente-chat />

    @php
        $iconoCalendario = '<svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>';
        $iconoFlecha = '<svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/></svg>';

        $enlacesSecciones = [
            ['#inicio', 'Inicio'],
            ['#servicios', 'Tratamientos'],
            ['#nosotros', 'La doctora'],
            ['#galeria', 'El consultorio'],
            ['#testimonios', 'Testimonios'],
            ['#contacto', 'Contacto'],
        ];

        $urlPortal = Route::has('login') ? (auth()->check() ? url('/dashboard') : route('login')) : url('/login');
        // Lleva al acceso del personal: los pacientes no tienen cuenta (24/11/2026, antes "Portal Paciente").
        $textoPortal = auth()->check() ? 'Ir al panel' : 'Acceso del personal';

        $compromisos = [
            ['Tu expediente, siempre a la mano:', 'guardamos tu historia y tus tratamientos de forma privada; solo los ve el personal que te atiende.'],
            ['Instrumental estéril en cada consulta:', 'se esteriliza y empaca por separado, y lo abrimos frente a ti.'],
            ['Tu cita empieza a tiempo:', 'reservamos tu horario solo para ti, para que no esperes en la sala.'],
        ];

    @endphp

    @include('partials.portada-barra-promocion')

    <!-- ============ Navegación ============ -->
    {{-- 01/12/2026: transparente mientras está sobre la foto de la primera pantalla
         (data-sobre-foto); al bajar o con el menú abierto se vuelve sólido. --}}
    <header x-data="{ mobileMenuOpen: false, arriba: true }"
            x-init="arriba = window.scrollY < 24"
            @scroll.window.passive="arriba = window.scrollY < 24"
            :data-sobre-foto="arriba && ! mobileMenuOpen ? '' : null"
            data-sobre-foto
            class="portada-cabecera sticky top-0 z-40 pt-[env(safe-area-inset-top)]">
        <div class="mx-auto max-w-7xl 2xl:max-w-[88rem] px-4 sm:px-6 lg:px-8">
            <nav class="flex h-[4.5rem] items-center justify-between gap-2 sm:gap-4" aria-label="Navegación principal">

                <!-- Marca global (x-marca) -->
                <x-marca :href="url('/')" texto-desde="xl" aria-label="Dra. Melissa López, Odontología Integral: ir al inicio" />

                <!-- Menú de escritorio (>= 1024px) -->
                <div class="hidden items-center gap-5 whitespace-nowrap text-sm font-medium text-ink-soft lg:flex xl:gap-7">
                    @foreach ($enlacesSecciones as [$href, $texto])
                        <a href="{{ $href }}" data-scrollspy-link @if ($loop->first) aria-current="location" @endif class="landing-nav-link relative inline-flex min-h-11 items-center transition-colors hover:text-ink after:absolute after:inset-x-0 after:bottom-1.5 after:h-px after:origin-left after:scale-x-0 after:bg-brand-500 after:transition-transform after:duration-200">{{ $texto }}</a>
                    @endforeach
                </div>

                <!-- Acciones -->
                <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                    {{-- 27/11/2026: se probó el teléfono aquí en pantallas grandes y el usuario pidió quitarlo. --}}
                    <a href="{{ $urlPortal }}" data-acceso-personal class="hidden min-h-11 items-center rounded-full px-4 text-sm font-semibold text-ink-soft transition-colors hover:text-brand-700 sm:inline-flex">{{ $textoPortal }}</a>

                    <a href="{{ route('citas.publica.create') }}" class="p-boton !hidden !min-h-11 !px-5 !text-sm sm:!inline-flex">Agendar cita</a>

                    {{-- 27/11/2026: llamar sin bajar en el celular (en un 360×640 el teléfono de la
                         bienvenida queda abajo del borde); desde 640 px ya se ve "Agendar Cita". --}}
                    <a href="{{ $contacto['telefono_enlace'] }}" data-llamar-encabezado
                       aria-label="Llamar al consultorio: {{ $contacto['telefono'] }}"
                       class="p-circulo inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-line bg-white text-brand-600 transition-colors hover:text-brand-700 max-[359px]:hidden sm:hidden">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 5.5A2.5 2.5 0 0 1 5.5 3h1.6a1 1 0 0 1 .95.68l1.2 3.6a1 1 0 0 1-.5 1.2l-1.8.9a11 11 0 0 0 5.6 5.6l.9-1.8a1 1 0 0 1 1.2-.5l3.6 1.2a1 1 0 0 1 .68.95v1.6A2.5 2.5 0 0 1 18.5 21h-.5C9.7 21 3 14.3 3 6v-.5z"/></svg>
                    </a>

                    <!-- Botón de menú (móvil y tablet) -->
                    <button type="button"
                            @click="mobileMenuOpen = !mobileMenuOpen"
                            :aria-expanded="mobileMenuOpen.toString()"
                            :aria-label="mobileMenuOpen ? 'Cerrar menú de navegación' : 'Abrir menú de navegación'"
                            aria-controls="mobile-navigation-menu"
                            class="p-circulo inline-flex h-11 w-11 items-center justify-center rounded-full border border-line bg-white text-ink transition-colors hover:text-brand-700 lg:hidden">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path :class="{'hidden': mobileMenuOpen, 'inline-flex': !mobileMenuOpen}" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 7h16M4 12h16M4 17h16" />
                            <path :class="{'hidden': !mobileMenuOpen, 'inline-flex': mobileMenuOpen}" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </nav>
        </div>

        <!-- Menú móvil desplegable -->
        <div id="mobile-navigation-menu"
             x-cloak
             x-show="mobileMenuOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-out duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click.outside="mobileMenuOpen = false"
             @keydown.escape.window="mobileMenuOpen = false"
             class="max-h-[calc(100dvh-4.5rem)] overflow-y-auto overscroll-contain border-t border-line bg-white px-4 pb-[max(1.25rem,env(safe-area-inset-bottom))] pt-3 shadow-lift lg:hidden">

            <nav class="flex flex-col gap-1 text-base font-medium text-ink" aria-label="Menú móvil">
                @foreach ($enlacesSecciones as [$href, $texto])
                    <a href="{{ $href }}" data-scrollspy-link @if ($loop->first) aria-current="location" @endif @click="mobileMenuOpen = false" class="landing-mobile-nav-link flex min-h-12 items-center justify-between rounded-2xl px-4 transition-colors hover:bg-white">
                        <span>{{ $texto }}</span>
                        <svg class="h-4 w-4 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                @endforeach
            </nav>

            <div class="mt-4 grid gap-2.5 border-t border-line pt-4">
                <a href="{{ route('citas.publica.create') }}" @click="mobileMenuOpen = false" class="p-boton w-full">Agendar cita</a>
                <a href="{{ $urlPortal }}" @click="mobileMenuOpen = false" class="p-boton p-boton--borde w-full text-tinta">{{ $textoPortal }}</a>
            </div>
        </div>
    </header>

    <main>
        <!-- ============ Primera pantalla: retrato ============ -->
        {{--
            01/12/2026 Dirección "Retrato": la foto llena la pantalla bajo el encabezado
            transparente, el nombre de la doctora es el título y una franja oscura
            cierra con los datos que un paciente busca primero (valoración, horario,
            dirección). Todo sale de la configuración y del catálogo: nada fijo.
            La foto de fábrica es de catálogo y NO es la doctora: su texto alternativo
            no dice que lo sea. Ella sube la real en Contenido → Galería.
        --}}
        @php
            $lugar = trim((string) preg_replace('/^.*\b\d{5}\s*/', '', $contacto['direccion'] ?? ''));
            // Del catálogo (Tratamientos → «Valoración»); sin ella, no se muestra.
            $duracionValoracion = ($valoracion ?? null)?->duracion_estimada;
            // Horario (01/12/2026, casos extremos): solo el de Panel › Horarios; sin él no se
            // muestra (antes salía un texto fijo de la configuración que nadie confirmó y
            // contradecía al pie). Con un solo horario para toda la semana va completo; con
            // horarios distintos, solo el de hoy y el enlace a la semana del pie, para que la
            // franja mida lo mismo con 1 o 7 horarios y siga a la vista en escritorio.
            $lineasHorario = $horarioSemanal ?? [];
            $horarioFranja = match (true) {
                count($lineasHorario) === 0 => null,
                count($lineasHorario) === 1 => [$lineasHorario[0], null],
                default => [
                    ($horarioHoy ?? null)
                        ? "Hoy de {$horarioHoy->hora_apertura}:00 a {$horarioHoy->hora_cierre}:00 hrs"
                        : 'Hoy no hay consulta',
                    ['Ver toda la semana', '#contacto'],
                ],
            };
            $datosInicio = array_values(array_filter([
                $duracionValoracion
                    ? ['Primera valoración', $duracionValoracion.' minutos', null, null]
                    : null,
                $horarioFranja ? ['Horario', $horarioFranja[0], null, $horarioFranja[1]] : null,
                filled($contacto['direccion'] ?? null)
                    ? ['Dirección', $contacto['direccion'], '#ubicacion', null]
                    : null,
                ($pacientesALaVez ?? 1) === 1
                    ? ['Atención', 'Un paciente a la vez', null, null]
                    : null,
            ], fn ($dato) => $dato && filled($dato[1])));
        @endphp
        {{-- 01/12/2026 (el usuario la vio muy oscura): en celular la foto va arriba, limpia,
             y el texto debajo sobre blanco; desde 640 px el texto va encima de la foto. --}}
        <section id="inicio" aria-labelledby="titulo-inicio" class="portada-inicio relative isolate flex flex-col bg-white text-tinta sm:text-white">
            <div class="portada-inicio__foto relative flex flex-1 flex-col">
                <div class="portada-inicio__marco">
                    {{-- 25/11/2026: la de fábrica va en WebP con el JPG de respaldo; la real, tal cual. --}}
                    <picture>
                        @unless ($fotoInicio ?? null)
                            <source type="image/webp" srcset="{{ asset('images/dentissa/hero-inicio.webp') }}">
                        @endunless
                        <img src="{{ ($fotoInicio ?? null) ? asset('storage/'.$fotoInicio) : asset('images/dentissa/hero-inicio.jpg') }}"
                             alt="{{ ($fotoInicio ?? null) ? 'El consultorio de la Dra. Melissa López' : 'Una dentista conversa con su paciente en el sillón dental' }}"
                             width="1376" height="768" fetchpriority="high"
                             class="absolute inset-0 h-full w-full object-cover object-[68%_35%]">
                    </picture>
                    <div aria-hidden="true" class="portada-inicio__velo absolute inset-0"></div>
                </div>

                <div class="mx-auto mt-auto w-full max-w-7xl 2xl:max-w-[88rem] px-4 pb-8 pt-6 sm:px-6 sm:pb-10 sm:pt-[calc(var(--alto-cabecera)+3rem)] lg:px-8 lg:pb-12">
                    <h1 id="titulo-inicio" class="hero-entra portada-nombre max-w-[11ch]">
                        Dra. Melissa López N.
                    </h1>

                    <p class="hero-entra mt-4 max-w-[36ch] text-lg text-ink-soft [animation-delay:50ms] sm:text-xl sm:text-white/90">
                        {{ Str::finish('Odontología integral'.($lugar ? ' en '.$lugar : ''), '.') }} Agenda en línea o por teléfono.
                    </p>

                    <div class="hero-entra mt-7 flex flex-col gap-3 [animation-delay:100ms] sm:flex-row sm:flex-wrap">
                        <a href="{{ route('citas.publica.create') }}" class="p-boton">Agendar cita</a>
                        {{-- 25/11/2026: en celular va debajo del botón; a la derecha lo tapaba el botón flotante. --}}
                        <a href="{{ $contacto['telefono_enlace'] }}" class="p-boton p-boton--borde tabular-nums" data-hero-telefono
                           aria-label="Llamar al consultorio: {{ $contacto['telefono'] }}">
                            Llamar · {{ $contacto['telefono'] }}
                        </a>
                    </div>

                    @if ($estadoConsultorio)
                        <p class="hero-entra mt-5 inline-flex items-center gap-2 text-sm text-ink-soft [animation-delay:150ms] sm:text-white/85">
                            <span class="h-2 w-2 shrink-0 rounded-full {{ $estadoConsultorio['abierto'] ? 'bg-brand-500 sm:bg-brand-300' : 'bg-field sm:bg-white/40' }}" aria-hidden="true"></span>
                            {{ $estadoConsultorio['texto'] }}
                        </p>
                    @endif
                </div>
            </div>

            @if ($datosInicio)
                {{-- 01/12/2026: rosa de marca claro (antes blanco): color desde la primera pantalla. --}}
                <div class="bg-brand-100 text-tinta" data-franja-datos>
                    {{-- pr-20: el botón flotante de ayuda no tapa el último dato. --}}
                    {{-- 01/12/2026 (casos extremos): desde 1024 px la dirección ocupa dos columnas y
                         como máximo 2 líneas (completa al pasar el puntero y en «Dónde estamos»),
                         para que una dirección de 200 caracteres no empuje la franja abajo del borde. --}}
                    @php
                        $columnasDatos = count($datosInicio) + (collect($datosInicio)->contains(fn ($dato) => $dato[2] === '#ubicacion') ? 1 : 0);
                    @endphp
                    <dl @class([
                        'mx-auto grid max-w-7xl 2xl:max-w-[88rem] gap-x-8 gap-y-5 py-7 pl-4 pr-20 sm:grid-cols-2 sm:pl-6 lg:py-8 lg:pl-8',
                        'lg:grid-cols-5' => $columnasDatos === 5,
                        'lg:grid-cols-4' => $columnasDatos === 4,
                        'lg:grid-cols-3' => $columnasDatos === 3,
                    ]) data-datos-inicio>
                        @foreach ($datosInicio as [$etiqueta, $valor, $enlace, $nota])
                            <div @class(['min-w-0', 'lg:col-span-2' => $enlace === '#ubicacion'])>
                                <dt class="text-sm text-ink-soft">{{ $etiqueta }}</dt>
                                <dd class="mt-1 text-base font-semibold leading-snug text-tinta [overflow-wrap:anywhere] lg:text-lg">
                                    @if ($enlace)
                                        <a href="{{ $enlace }}" title="{{ $valor }}" class="inline-flex min-h-11 items-center underline decoration-tinta/25 underline-offset-4 transition-colors hover:text-brand-700 hover:decoration-current"><span class="lg:line-clamp-2">{{ $valor }}</span></a>
                                    @else
                                        {{ $valor }}
                                    @endif
                                </dd>
                                @if ($nota)
                                    <dd><a href="{{ $nota[1] }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-brand-700 underline decoration-brand-700/30 underline-offset-4 hover:decoration-current" data-ver-semana>{{ $nota[0] }}</a></dd>
                                @endif
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endif
        </section>

        <!-- ============ Tratamientos ============ -->
        {{--
            01/12/2026 Dirección "Retrato": sin etiqueta con rayita ni texto de folleto. El
            título dice qué hay y la línea de abajo, cómo se agenda. Tarjetas con la foto
            arriba (sin velo oscuro) y el texto debajo sobre blanco.
        --}}
        @php
            // 01/12/2026: con 1 o 2 especialidades, desde 1024 px el título va en la
            // primera tercia y las tarjetas en las otras dos (a media pantalla cada
            // foto medía más de 800 px de ancho en 1920).
            $pocosServicios = $servicios->isNotEmpty() && $servicios->count() <= 2;
        @endphp
        {{-- 01/12/2026: fondo rosa muy claro a todo el ancho (ritmo de color de la portada);
             las tarjetas quedan blancas encima. --}}
        <section id="servicios" aria-labelledby="titulo-servicios" class="bg-brand-50">
          <div @class([
            'mx-auto max-w-7xl 2xl:max-w-[88rem] px-4 py-20 sm:px-6 lg:px-8 lg:py-28',
            'lg:grid lg:grid-cols-3 lg:gap-x-4' => $pocosServicios,
          ])>
            <div @class(['lg:pr-10' => $pocosServicios])>
                <h2 id="titulo-servicios" class="text-4xl text-tinta sm:text-5xl">Tratamientos</h2>

                @if ($servicios->isNotEmpty())
                    <p class="mt-4 max-w-2xl text-lg text-ink-soft">
                        Elige una especialidad para ver qué incluye y agendar en línea{{ $servicios->contains(fn ($servicio) => $servicio->tratamientos->isEmpty()) ? '; las demás las agendamos contigo por teléfono' : '' }}.
                    </p>

                    {{-- 01/12/2026: para quien llega sin saber qué necesita. La duración y el
                         enlace salen del tratamiento «Valoración»; sin él, no aparece. --}}
                    @if ($duracionValoracion)
                        <div class="mt-8 max-w-md border-t border-line pt-6" data-ayuda-valoracion>
                            <h3 class="text-xl text-tinta">¿No sabes cuál elegir?</h3>
                            <p class="mt-2 text-base text-ink-soft">
                                Agenda una valoración de {{ $duracionValoracion }} minutos y la doctora te dice qué tratamiento necesitas.
                            </p>
                            <a href="{{ route('citas.publica.create', ['tratamiento' => $valoracion->id]) }}" class="p-boton p-boton--borde mt-5 text-tinta">Agendar valoración</a>
                        </div>
                    @endif
                @endif
            </div>

            @if ($servicios->isNotEmpty())
                {{--
                    Carrusel "Fila": una tarjeta por especialidad activa. Las que tienen
                    tratamientos activos se agendan en línea (la agenda abre con esa
                    especialidad elegida); las demás llevan al teléfono del consultorio.
                --}}
                <div x-data="carruselServicios" @class(['carrusel-portada relative mt-10', 'lg:col-span-2 lg:mt-0' => $pocosServicios]) role="region" aria-roledescription="carrusel" aria-label="Especialidades">
                    <button type="button" x-show="posiciones > 1" x-on:click="anterior()" class="carrusel-flecha carrusel-flecha-izq focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400" aria-label="Especialidades anteriores">
                        <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    </button>

                    <div x-ref="pista" x-on:scroll.passive="alDesplazar()" tabindex="0" @class(['carrusel-pista focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400', 'carrusel-pista--pocas' => $servicios->count() <= 2]) aria-label="Especialidades; desliza para ver más">
                        @foreach ($servicios as $servicio)
                            @php
                                $enLinea = $servicio->tratamientos->isNotEmpty();
                                $cuantos = $servicio->tratamientos->count();
                            @endphp
                            <a href="{{ $enLinea ? route('citas.publica.create', ['servicio' => $servicio->id]) : $contacto['telefono_enlace'] }}"
                               data-servicio="{{ $servicio->id }}"
                               aria-label="{{ $servicio->nombre }}: {{ $enLinea ? 'agendar en línea' : 'agendar por teléfono' }}"
                               class="tarjeta-servicio group flex min-w-0 flex-col overflow-hidden rounded-2xl border border-line bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 focus-visible:ring-offset-4">
                                {{-- 01/12/2026: en tarjeta con borde (pedido del usuario); la foto pegada al borde, el texto con su margen. --}}
                                <span class="foto-servicio block aspect-[4/3] overflow-hidden bg-shell">
                                    <img src="{{ $servicio->fotoPublica() }}" alt="" loading="lazy" decoding="async"
                                         class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.03] motion-reduce:transition-none motion-reduce:group-hover:scale-100">
                                </span>

                                <div class="flex flex-1 flex-col p-5 sm:p-6">
                                    <span @class([
                                        'text-sm font-medium',
                                        'text-brand-700' => $enLinea,
                                        'text-muted' => ! $enLinea,
                                    ]) data-forma-agendar>{{ $enLinea ? 'Agenda en línea' : 'Agenda por teléfono' }}</span>
                                    <h3 class="mt-1 text-2xl text-tinta [overflow-wrap:anywhere]">{{ $servicio->nombre }}</h3>
                                    @if ($descripcion = $servicio->descripcionPublica())
                                        <p class="mt-2 line-clamp-3 text-base text-ink-soft">{{ $descripcion }}</p>
                                    @endif
                                    <span class="mt-auto inline-flex min-h-11 items-center gap-1.5 pt-4 text-base font-semibold text-tinta underline decoration-tinta/25 underline-offset-4 transition-colors group-hover:text-brand-700 group-hover:decoration-current">
                                        {{ $enLinea ? ($cuantos === 1 ? 'Ver tratamiento y agendar' : "Ver {$cuantos} tratamientos y agendar") : 'Llamar · '.$contacto['telefono'] }}
                                        <span class="transition-transform duration-200 ease-out group-hover:translate-x-0.5 motion-reduce:transition-none">{!! $iconoFlecha !!}</span>
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>

                    <button type="button" x-show="posiciones > 1" x-on:click="siguiente()" class="carrusel-flecha carrusel-flecha-der focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400" aria-label="Más especialidades">
                        <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </button>

                    {{-- Un punto por posición; separación pareja también junto al activo (alargado). --}}
                    <div x-show="posiciones > 1" class="mt-6 flex items-center justify-center" aria-hidden="true">
                        <template x-for="i in posiciones" :key="i">
                            <button type="button" tabindex="-1" x-on:click="ir(i - 1)" class="flex h-6 items-center px-1">
                                <span class="h-2 rounded-full transition-[width,background-color] duration-200 ease-out"
                                      :class="actual === i - 1 ? 'w-[1.375rem] bg-tinta' : 'w-2 bg-line hover:bg-field'"></span>
                            </button>
                        </template>
                    </div>
                </div>
            @else
                {{-- 01/12/2026: sin especialidades publicadas ya no se muestra un catálogo de
                     ejemplo con duraciones y "Más solicitado" inventados; solo cómo agendar. --}}
                <div class="mt-8 flex max-w-2xl flex-col gap-6 border-t border-line pt-8" data-servicios-vacio>
                    <p class="text-lg text-ink-soft">
                        Pronto verás aquí las especialidades del consultorio. Mientras, agenda tu cita o llámanos y te decimos qué tratamiento necesitas.
                    </p>
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <a href="{{ route('citas.publica.create') }}" class="p-boton">Agendar cita</a>
                        <a href="{{ $contacto['telefono_enlace'] }}" class="p-boton p-boton--borde tabular-nums text-tinta">Llamar · {{ $contacto['telefono'] }}</a>
                    </div>
                </div>
            @endif
          </div>
        </section>

        <!-- ============ La doctora ============ -->
        {{--
            01/12/2026 Dirección "Retrato": fuera la ilustración plana, la etiqueta con
            rayita, el texto de folleto ("absoluta serenidad") y las palomitas verdes.
            Queda lo que pasa en cada consulta, numerado, y la misión y visión que la
            doctora edita en Configuración → Datos del consultorio. Mismo acomodo que
            Tratamientos: título en la primera tercia, contenido en las otras dos.
        --}}
        <section id="nosotros" aria-labelledby="titulo-nosotros" class="bg-white">
            <div class="mx-auto max-w-7xl 2xl:max-w-[88rem] px-4 py-20 sm:px-6 lg:grid lg:grid-cols-3 lg:gap-x-4 lg:px-8 lg:py-28">
                <div class="lg:pr-10">
                    <h2 id="titulo-nosotros" class="text-4xl text-tinta sm:text-5xl">Cómo te atiende la doctora</h2>
                    <p class="mt-4 max-w-md text-lg text-ink-soft">Lo que pasa en cada consulta con la Dra. Melissa López N.</p>
                </div>

                <div class="mt-10 lg:col-span-2 lg:mt-0">
                    <ol class="divide-y divide-line border-y border-line" data-compromisos>
                        @foreach ($compromisos as [$fuerte, $detalle])
                            <li class="grid grid-cols-[3rem_1fr] gap-x-4 py-6 sm:grid-cols-[4rem_1fr] sm:py-7">
                                <span class="text-2xl font-bold tabular-nums text-brand-600 sm:text-3xl" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <p class="text-lg text-ink-soft"><strong class="font-semibold text-tinta">{{ $fuerte }}</strong> {{ $detalle }}</p>
                            </li>
                        @endforeach
                    </ol>

                    {{-- Misión y Visión (24/11/2026): se editan en Configuración → Datos del consultorio. --}}
                    <dl class="mt-10 grid gap-8 sm:grid-cols-2" data-mision-vision>
                        @foreach (['Misión' => $contacto['mision'] ?? '', 'Visión' => $contacto['vision'] ?? ''] as $titulo => $texto)
                            @if (filled($texto))
                                <div>
                                    <dt class="text-base font-semibold text-brand-700">{{ $titulo }}</dt>
                                    <dd class="mt-2 text-base text-ink-soft">{{ $texto }}</dd>
                                </div>
                            @endif
                        @endforeach
                    </dl>
                </div>
            </div>
        </section>

        <!-- ============ El consultorio (galería) ============ -->
        {{--
            24/11/2026: las fotos de Contenido → Galería. Filas de 3 + 2 columnas que se
            alternan (2 + 3) para que no se vea una cuadrícula rígida; un número impar deja
            la última a todo el ancho.
            01/12/2026: fotos limpias (sin velo oscuro ni etiqueta en mayúsculas) con su
            título debajo, sobre rosa muy claro. Sin fotos ya no salen ilustraciones planas:
            dos datos reales del sistema (cuántos pacientes a la vez y el recordatorio).
        --}}
        @php
            $unoALaVez = ($pacientesALaVez ?? 1) === 1;
            $fotosGaleria = ($galeria ?? collect())->values()->map(fn ($foto, $i) => [
                asset('storage/'.$foto->url),
                $foto->titulo ?: 'Consultorio Dentissa',
                (string) $foto->descripcion,
                in_array($i % 4, [0, 3], true) ? 'md:col-span-3' : 'md:col-span-2',
            ]);
            if ($fotosGaleria->count() % 2 === 1 && $fotosGaleria->count() > 1) {
                $ultima = $fotosGaleria->pop();
                $ultima[3] = 'md:col-span-5';
                $fotosGaleria->push($ultima);
            }
            $datosConsultorio = [
                [$unoALaVez ? 'Un paciente a la vez' : 'Citas con hora exacta',
                    $unoALaVez
                        ? 'La doctora te atiende en persona y no junta citas: tu horario es solo tuyo.'
                        : 'Cada cita tiene su hora y su duración, para que no esperes de más.'],
                ['Te avisamos un día antes',
                    'El día hábil anterior a tu cita te llega un mensaje para confirmar o reagendar con un toque.'],
            ];
        @endphp
        <section id="galeria" aria-labelledby="titulo-galeria" class="bg-brand-50">
            <div class="mx-auto max-w-7xl 2xl:max-w-[88rem] px-4 py-20 sm:px-6 lg:px-8 lg:py-28">
                <h2 id="titulo-galeria" class="text-4xl text-tinta sm:text-5xl">El consultorio</h2>

                @if ($fotosGaleria->isNotEmpty())
                    <div class="mt-10 grid grid-cols-1 gap-x-5 gap-y-8 md:grid-cols-5">
                        @foreach ($fotosGaleria as [$imagen, $titulo, $texto, $columnas])
                            <figure class="min-w-0 {{ $columnas }}" data-foto-galeria>
                                <div class="h-56 overflow-hidden rounded-2xl bg-shell sm:h-72 lg:h-80">
                                    {{-- 01/12/2026 (casos extremos): si el archivo ya no existe, queda el recuadro de color en vez del ícono roto. --}}
                                    <img src="{{ $imagen }}" alt="{{ $titulo }}" class="h-full w-full object-cover" loading="lazy" decoding="async" onerror="this.remove()">
                                </div>
                                <figcaption class="mt-3">
                                    <span class="block text-lg font-semibold text-tinta [overflow-wrap:anywhere]">{{ $titulo }}</span>
                                    @if (filled($texto))
                                        <span class="mt-1 block max-w-xl text-base text-ink-soft line-clamp-3" title="{{ $texto }}">{{ $texto }}</span>
                                    @endif
                                </figcaption>
                            </figure>
                        @endforeach
                    </div>
                @else
                    <div class="mt-10 grid gap-5 md:grid-cols-2">
                        @foreach ($datosConsultorio as [$titulo, $texto])
                            <div class="rounded-2xl border border-line bg-white p-6 sm:p-8" data-dato-consultorio>
                                <h3 class="text-2xl text-tinta sm:text-3xl">{{ $titulo }}</h3>
                                <p class="mt-3 max-w-md text-lg text-ink-soft">{{ $texto }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <!-- ============ Promociones (solo si hay vigentes) ============ -->
        @include('partials.portada-promociones')

        <!-- ============ Casos antes / después ============ -->
        @include('partials.portada-casos')

        <!-- ============ Testimonios ============ -->
        @include('partials.portada-testimonios')

        <!-- ============ Tu primera visita ============ -->
        @include('partials.portada-primera-visita')

        <!-- ============ Preguntas frecuentes ============ -->
        @include('partials.portada-preguntas')

        <!-- ============ Ubicación con mapa ============ -->
        @include('partials.portada-ubicacion')

        <!-- ============ Llamada a agendar ============ -->
        {{--
            01/12/2026 Dirección "Retrato": el momento más fuerte de color de la página.
            Banda a todo el ancho en el rosa de marca (#c13866, texto blanco 5.2:1), plana:
            sin círculos difuminados, sombra ni etiqueta en mayúsculas, y un título que
            dice la acción en vez de "Comienza tu camino hacia una mejor sonrisa".
        --}}
        <section id="agendar" aria-labelledby="titulo-agendar" class="bg-brand-600 text-white">
            <div class="mx-auto flex max-w-7xl 2xl:max-w-[88rem] flex-col gap-8 px-4 py-16 sm:px-6 lg:flex-row lg:items-end lg:justify-between lg:px-8 lg:py-20">
                <div class="max-w-2xl">
                    <h2 id="titulo-agendar" class="text-4xl sm:text-5xl">Agenda tu cita</h2>
                    <p class="mt-4 text-lg text-white/90">
                        Elige el tratamiento, la fecha y el horario que mejor se adapten a tu día para tu cita en Dentissa.
                    </p>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                    <a href="{{ route('citas.publica.create') }}" class="p-boton !bg-white !text-brand-700 hover:!bg-brand-50">Elegir fecha y horario</a>
                    <a href="{{ $contacto['telefono_enlace'] }}" class="p-boton p-boton--borde tabular-nums" aria-label="Llamar al consultorio: {{ $contacto['telefono'] }}">Llamar · {{ $contacto['telefono'] }}</a>
                </div>
            </div>
        </section>
    </main>

    <!-- ============ Pie de página ============ -->
    {{-- 27/11/2026: 6.5rem abajo para que el único botón flotante (ayuda) no tape el texto final. --}}
    {{-- 01/12/2026: café oscuro de la marca (#2b2224); el casi negro se sentía pesado (decisión del usuario). --}}
    <footer id="contacto" class="bg-ink pb-[calc(6.5rem+env(safe-area-inset-bottom))] pt-16 text-white">
        <div class="mx-auto max-w-7xl 2xl:max-w-[88rem] px-4 sm:px-6 lg:px-8">
            {{-- 27/11/2026: cinco columnas con "Tu visita" (antes cuatro). --}}
            <div class="grid grid-cols-2 gap-x-6 gap-y-10 border-b border-white/10 pb-12 lg:grid-cols-5 lg:gap-8">

                <div class="col-span-2 space-y-4 lg:col-span-1">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('images/9.jpg') }}" alt="Logo Dentissa" class="h-11 w-11 shrink-0 rounded-full bg-white object-contain p-0.5">
                        <div>
                            <span class="block text-xl font-bold leading-none tracking-tight text-white">Dentissa</span>
                            <span class="mt-1 block firma text-lg leading-none text-brand-200">Dra. Melissa López</span>
                        </div>
                    </div>
                    {{-- 01/12/2026: un dato concreto en vez de "un ambiente cálido y seguro". --}}
                    <p class="max-w-sm text-base text-white/75">
                        {{ Str::finish('Odontología integral'.($lugar ? ' en '.$lugar : ''), '.') }} Agenda en línea o por teléfono.
                    </p>
                </div>

                {{-- 27/11/2026: atajos para planear la visita (idea de sitios de clínicas de referencia). --}}
                <div data-pie-tu-visita>
                    <h3 class="text-base font-semibold text-white">Tu visita</h3>
                    <ul class="mt-4 space-y-1 text-sm text-white/70">
                        <li><a href="{{ route('citas.publica.create') }}" class="inline-flex min-h-11 items-center transition-colors hover:text-white">Agendar cita</a></li>
                        <li><a href="{{ route('promociones.index') }}" class="inline-flex min-h-11 items-center transition-colors hover:text-white">Promociones</a></li>
                        @if (($faqs ?? collect())->isNotEmpty())
                            <li><a href="#preguntas" class="inline-flex min-h-11 items-center transition-colors hover:text-white">Preguntas frecuentes</a></li>
                        @endif
                        @if (filled($contacto['direccion'] ?? null))
                            <li><a href="#ubicacion" class="inline-flex min-h-11 items-center transition-colors hover:text-white">Cómo llegar</a></li>
                        @endif
                        <li><a href="{{ route('privacidad.aviso') }}" class="inline-flex min-h-11 items-center transition-colors hover:text-white">Aviso de privacidad</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-base font-semibold text-white">Tratamientos</h3>
                    <ul class="mt-4 space-y-1 text-sm text-white/70">
                        {{-- 25/11/2026: las especialidades reales del catálogo (antes una lista fija con
                             tratamientos que no existían). Sin catálogo, la lista de fábrica. --}}
                        @foreach (($servicios ?? collect())->isNotEmpty()
                            ? $servicios->take(5)->pluck('nombre')
                            : ['Valoración Integral', 'Limpieza Profiláctica', 'Resinas Biocompatibles', 'Extracciones Suaves'] as $tratamiento)
                            <li><a href="#servicios" class="inline-flex min-h-11 items-center transition-colors hover:text-white">{{ $tratamiento }}</a></li>
                        @endforeach
                    </ul>
                </div>

                <div class="col-span-2 sm:col-span-1">
                    <h3 class="text-base font-semibold text-white">Horarios</h3>
                    <ul class="mt-4 space-y-2 text-sm text-white/70">
                        @forelse ($horarioSemanal ?? [] as $linea)
                            <li data-horario-publico>{{ $linea }}</li>
                        @empty
                            <li>Consulta disponibilidad al agendar</li>
                        @endforelse
                        <li class="font-semibold text-brand-200">Atención con previa cita</li>
                    </ul>
                </div>

                <div class="col-span-2 sm:col-span-1">
                    <h3 class="text-base font-semibold text-white">Contacto y citas</h3>
                    <ul class="mt-4 space-y-1 text-sm text-white/70">
                        <li><a href="{{ $contacto['telefono_enlace'] }}" class="inline-flex min-h-11 items-center transition-colors hover:text-white">{{ $contacto['telefono'] }}</a></li>
                        @if (filled($contacto['direccion'] ?? null))
                            <li><a href="#ubicacion" class="inline-flex min-h-11 items-center transition-colors hover:text-white">{{ $contacto['direccion'] }}</a></li>
                        @endif
                        {{-- 26/11/2026: el correo sale de Configuración → Datos del consultorio (antes estaba fijo aquí). --}}
                        @if (filled($contacto['correo'] ?? null))
                            <li><a href="mailto:{{ $contacto['correo'] }}" class="inline-flex min-h-11 items-center break-all transition-colors hover:text-white">{{ $contacto['correo'] }}</a></li>
                        @endif
                        {{-- 27/11/2026: WhatsApp como enlace de la lista; se quitaron los botones
                             «WhatsApp» y «Acceso del personal» (este sigue en el encabezado). --}}
                        <li><a href="https://wa.me/{{ preg_replace('/\D/', '', $contacto['whatsapp']) }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center transition-colors hover:text-white" data-pie-whatsapp>Escribir por WhatsApp<span class="sr-only"> (se abre en otra pestaña)</span></a></li>
                    </ul>
                </div>
            </div>

            @php
                // 27/11/2026: solo las redes con enlace en Configuración → Datos del consultorio.
                $redes = array_filter([
                    'Instagram' => ['url' => $contacto['instagram'] ?? null, 'icono' => '<rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="17.3" cy="6.7" r="1.2" fill="currentColor"/>'],
                    'Facebook' => ['url' => $contacto['facebook'] ?? null, 'icono' => '<path fill="currentColor" d="M13.5 21v-7.5h2.6l.4-3h-3V8.6c0-.9.3-1.5 1.5-1.5h1.6V4.4c-.3 0-1.2-.1-2.3-.1-2.3 0-3.8 1.4-3.8 3.9v2.3H8v3h2.5V21h3z"/>'],
                    'TikTok' => ['url' => $contacto['tiktok'] ?? null, 'icono' => '<path fill="currentColor" d="M16.6 3c.3 2.2 1.6 3.6 3.9 3.8v3a7 7 0 0 1-3.9-1.3v6.1a5.6 5.6 0 1 1-5.6-5.6c.3 0 .6 0 .9.1v3.1a2.6 2.6 0 1 0 1.8 2.4V3h2.9z"/>'],
                ], fn ($red) => filled($red['url']));
            @endphp

            {{-- 27/11/2026: sin responsable sanitario ni clave COFEPRIS (decisión del usuario).
                 Fila final alineada al centro y sin repetir «Aviso de privacidad» (ya está
                 en «Tu visita»). --}}
            <div class="flex min-h-11 flex-col items-center justify-between gap-3 pt-6 text-center text-xs text-white/60 sm:flex-row sm:text-left">
                <p>© {{ date('Y') }} Dentissa &bull; Dra. Melissa López N. Todos los derechos reservados.</p>
                @if ($redes)
                    <ul class="flex items-center gap-1" data-pie-redes>
                        @foreach ($redes as $nombre => $red)
                            <li>
                                <a href="{{ $red['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $nombre }} (se abre en otra pestaña)"
                                   class="inline-flex h-11 w-11 items-center justify-center rounded-full text-white/70 transition-colors hover:bg-white/10 hover:text-white">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">{!! $red['icono'] !!}</svg>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </footer>

    <script>
        const scrollSpyLinks = [...document.querySelectorAll('[data-scrollspy-link]')];
        const scrollSpySections = [...new Map(scrollSpyLinks.map((link) => {
            const section = document.getElementById(decodeURIComponent(link.hash.slice(1)));
            return section ? [section.id, section] : null;
        }).filter(Boolean)).values()];

        const updateActiveNavigation = () => {
            if (!scrollSpySections.length) return;

            const headerBottom = document.querySelector('header.sticky')?.getBoundingClientRect().bottom ?? 0;
            const activationLine = headerBottom + 32;
            let activeSection = scrollSpySections[0];

            for (const section of scrollSpySections) {
                if (section.getBoundingClientRect().top <= activationLine) {
                    activeSection = section;
                } else {
                    break;
                }
            }

            const atPageEnd = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2;
            if (atPageEnd) activeSection = scrollSpySections.at(-1);

            for (const link of scrollSpyLinks) {
                const isActive = decodeURIComponent(link.hash.slice(1)) === activeSection.id;
                if (isActive) {
                    link.setAttribute('aria-current', 'location');
                } else {
                    link.removeAttribute('aria-current');
                }
            }
        };

        let scrollSpyFrame = null;
        const scheduleActiveNavigationUpdate = () => {
            if (scrollSpyFrame !== null) return;
            scrollSpyFrame = requestAnimationFrame(() => {
                updateActiveNavigation();
                scrollSpyFrame = null;
            });
        };

        window.addEventListener('scroll', scheduleActiveNavigationUpdate, { passive: true });
        window.addEventListener('resize', scheduleActiveNavigationUpdate);
        window.addEventListener('hashchange', scheduleActiveNavigationUpdate);
        updateActiveNavigation();

        // Desplazamiento hacia las secciones del menú con el desplazamiento suave
        // NATIVO del navegador (no un bucle en el hilo principal). Si la persona
        // pidió reducir el movimiento en su sistema, el salto es directo.
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

        document.addEventListener('click', (event) => {
            const clicked = event.target instanceof Element ? event.target : event.target.parentElement;
            const link = clicked?.closest('a[href^="#"]');
            if (!link) return;

            const target = document.getElementById(decodeURIComponent(link.hash.slice(1)));
            if (!target) return;

            event.preventDefault();
            const header = document.querySelector('header.sticky');
            const offset = (header?.getBoundingClientRect().height ?? 0) + 12;
            const destination = Math.max(0, target.getBoundingClientRect().top + window.scrollY - offset);

            window.scrollTo({ top: destination, behavior: prefersReducedMotion.matches ? 'auto' : 'smooth' });
            history.pushState(null, '', link.hash);
        });
    </script>
</body>
</html>
