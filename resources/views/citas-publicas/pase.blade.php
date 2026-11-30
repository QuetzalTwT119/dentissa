<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
        <meta name="theme-color" content="#fbf7f3">
        {{-- El enlace firmado funciona como una llave. --}}
        <meta name="robots" content="noindex, nofollow">
        @include('partials.favicon')
        <title>Tu pase de entrada — Dentissa Odontología Integral</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-[100dvh] bg-cream pt-[env(safe-area-inset-top)] pb-[env(safe-area-inset-bottom)] font-sans text-ink antialiased">
        @php
            $fecha = $cita->fecha_hora->copy()->locale('es');
        @endphp
        <main class="flex min-h-[100dvh] items-center justify-center px-4 py-8">
            <div class="w-full max-w-md rounded-4xl border border-line bg-white p-6 text-center shadow-lift sm:p-10">
                <p class="firma text-2xl text-brand-600">Melissa López N.</p>

                @if ($vigente)
                    <h1 class="mt-3 text-title-2 text-ink">Tu pase de entrada</h1>
                    <p class="mt-2 text-callout text-muted">Hola, {{ $cita->paciente?->nombre }}. Muestra este código en la puerta del consultorio.</p>
                    <img src="{{ $qr }}" width="256" height="256" alt="Código QR para entrar al consultorio" class="mx-auto mt-6 aspect-square w-64 max-w-full rounded-2xl border border-line bg-white p-2">
                @else
                    <h1 class="mt-3 text-title-2 text-ink">Este pase ya no está activo.</h1>
                    <p class="mt-2 text-callout text-muted">La cita terminó o fue cancelada. Si necesitas ayuda, llama al {{ config('dentissa.contacto.telefono') }}.</p>
                @endif

                <div class="mt-6 rounded-2xl border border-line bg-cream px-5 py-4 text-left text-sm">
                    <p class="text-xs font-semibold uppercase tracking-label text-muted">Fecha y hora</p>
                    <p class="mt-1 font-semibold text-ink">{{ ucfirst($fecha->translatedFormat('l j \d\e F \d\e Y')) }} · {{ $fecha->format('H:i') }} hrs</p>
                </div>

                @if ($vigente)
                    <p class="mt-5 text-footnote text-muted">Abre la puerta desde {{ $minutosAntes }} minutos antes de tu cita. Es personal: no lo compartas.</p>
                @else
                    <a href="{{ route('citas.publica.create') }}" class="btn-brand mt-6 w-full py-3">Agendar una cita</a>
                @endif
            </div>
        </main>
    </body>
</html>
