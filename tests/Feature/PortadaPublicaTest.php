<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortadaPublicaTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_portada_muestra_la_nueva_identidad_y_dirige_a_la_agenda_validada(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Dra. Melissa López')
            // 01/12/2026 (dirección "Retrato"): el título es el nombre de la doctora;
            // ya no la frase con la palabra en cursiva ("sin prisas").
            ->assertSeeInOrder(['id="titulo-inicio"', 'Dra. Melissa López N.'], false)
            ->assertDontSee('explicada paso a paso')
            ->assertSee('Agendar cita')
            ->assertDontSee('Agendar mi valoración')
            ->assertSee('Llamar · '.config('dentissa.contacto.telefono'))
            ->assertSee(config('dentissa.contacto.telefono_enlace'))
            ->assertSee('Elegir fecha y horario')
            ->assertSee(route('citas.publica.create'))
            ->assertSee('/images/dentissa/hero-inicio.jpg')
            ->assertSee('fetchpriority="high"', false)
            ->assertSee('/images/9.jpg')
            ->assertSee('data-scrollspy-link', false)
            ->assertSee('updateActiveNavigation', false)
            ->assertSee('aria-current="location"', false)
            ->assertDontSee('https://fonts.googleapis.com')
            ->assertDontSee('/citas-publicas')
            ->assertDontSee('744 000 0000')
            ->assertDontSee('contacto@dentissa.mx')
            ->assertDontSee('+500 pacientes satisfechos');
    }
    /** 24/11/2026: "Tu primera visita" en 3 pasos y la ubicación con mapa de Google. */
    /** 24/11/2026: el enlace va al acceso del personal; los pacientes no tienen cuenta. */
    public function test_el_enlace_de_acceso_es_para_el_personal_y_no_para_pacientes(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Acceso del personal')
            ->assertSee(route('login'), false)
            ->assertDontSee('Portal Paciente');

        $this->actingAs(\App\Models\User::factory()->create())->get('/')->assertOk()
            ->assertSee('Ir al panel')
            ->assertDontSee('>Dashboard<', false);
    }

    public function test_muestra_primera_visita_y_ubicacion_con_mapa(): void
    {
        config(['dentissa.contacto.direccion' => 'Blvd. Montebello 228, 78421 Pozos, S.L.P.']);

        $html = $this->get('/')->assertOk()
            ->assertSee('data-primera-visita', false)
            ->assertSeeInOrder(['Paso 01', 'Elige tu horario', 'Paso 02', 'Recibe la confirmación', 'Paso 03', 'Te esperamos'])
            ->assertSee('data-ubicacion', false)
            ->assertSee('Blvd. Montebello 228, 78421 Pozos, S.L.P.')
            ->getContent();

        $direccion = urlencode('Blvd. Montebello 228, 78421 Pozos, S.L.P.');
        $this->assertStringContainsString('https://maps.google.com/maps?q='.$direccion.'&amp;z=16&amp;output=embed', $html);
        $this->assertStringContainsString('https://www.google.com/maps/dir/?api=1&amp;destination='.$direccion, $html);
        $this->assertMatchesRegularExpression('#<iframe[^>]*loading="lazy"#', $html);

        // Sin dirección no hay mapa vacío.
        config(['dentissa.contacto.direccion' => '']);
        $this->get('/')->assertOk()->assertDontSee('data-ubicacion', false)->assertDontSee('<iframe', false);
    }
    /** 24/11/2026: lo que tenían los sitios de referencia y faltaba (sin certificados). */
    public function test_casos_whatsapp_flotante_y_mision_vision(): void
    {
        // Sin casos con foto, no hay sección vacía.
        $this->get('/')->assertOk()->assertDontSee('data-casos', false)
            // 27/11/2026: WhatsApp ya no es botón flotante aparte; va en el menú de ayuda.
            ->assertDontSee('data-whatsapp-flotante', false)
            ->assertSee('data-menu-ayuda', false)
            ->assertSee('data-mision-vision', false)
            ->assertSee(config('dentissa.contacto.mision'))
            ->assertSee(config('dentissa.contacto.vision'))
            ->assertDontSee('Certificad');

        $caso = \App\Models\Caso::create(['titulo' => 'Blanqueamiento de Ana', 'descripcion' => 'Dos sesiones.', 'activo' => true, 'orden' => 1]);
        foreach (['antes.jpg', 'despues.jpg'] as $i => $archivo) {
            \App\Models\Imagen::create(['titulo' => $archivo, 'url' => 'casos/'.$archivo, 'tipo' => \App\Enums\TipoImagen::Caso, 'referencia_id' => $caso->id, 'orden' => $i, 'activa' => true]);
        }
        \App\Models\Caso::create(['titulo' => 'Caso sin fotos', 'activo' => true, 'orden' => 2]);

        $this->get('/')->assertOk()
            ->assertSee('data-casos', false)
            ->assertSee('Blanqueamiento de Ana')
            ->assertSeeInOrder(['Antes', 'Después'])
            ->assertSee('storage/casos/antes.jpg', false)
            ->assertDontSee('Caso sin fotos');
    }
    /** 24/11/2026: Galería y Preguntas frecuentes del panel salen en la portada (antes no). */
    public function test_galeria_y_preguntas_del_panel_salen_en_la_portada(): void
    {
        // Sin fotos ni preguntas: 2 datos reales del consultorio (01/12/2026: antes 2
        // ilustraciones planas) y sin sección de preguntas.
        $html = $this->get('/')->assertOk()->assertDontSee('data-preguntas', false)->getContent();
        $this->assertSame(0, substr_count($html, 'data-foto-galeria'));
        $this->assertSame(2, substr_count($html, 'data-dato-consultorio'));
        $this->assertStringNotContainsString('/images/ilustraciones/', $html);

        foreach (['Sala de espera', 'Sillón dental', 'Recepción'] as $i => $titulo) {
            \App\Models\Imagen::create(['titulo' => $titulo, 'descripcion' => 'Foto '.$i, 'url' => "galeria/foto{$i}.jpg", 'tipo' => \App\Enums\TipoImagen::Galeria, 'orden' => $i, 'activa' => true]);
        }
        \App\Models\Imagen::create(['titulo' => 'Oculta', 'url' => 'galeria/oculta.jpg', 'tipo' => \App\Enums\TipoImagen::Galeria, 'orden' => 9, 'activa' => false]);
        \App\Models\PreguntaFrecuente::create(['pregunta' => '¿Atienden niños?', 'respuesta' => 'Sí, con odontopediatría.', 'activa' => true, 'orden' => 1]);
        \App\Models\PreguntaFrecuente::create(['pregunta' => 'Pregunta apagada', 'respuesta' => 'No sale.', 'activa' => false, 'orden' => 2]);

        $html = $this->get('/')->assertOk()
            ->assertSeeInOrder(['Sala de espera', 'Sillón dental', 'Recepción'])
            ->assertDontSee('Oculta')
            ->assertSee('data-preguntas', false)
            ->assertSee('¿Atienden niños?')
            ->assertSee('Sí, con odontopediatría.')
            ->assertDontSee('Pregunta apagada')
            ->getContent();
        $this->assertSame(3, substr_count($html, 'data-foto-galeria'));
        $this->assertStringContainsString('storage/galeria/foto0.jpg', $html);
        $this->assertStringNotContainsString('data-dato-consultorio', $html);
        // Impar: la última ocupa todo el ancho.
        $this->assertStringContainsString('md:col-span-5', $html);
    }

    /** 25/11/2026 (QA en producción): el pie listaba tratamientos que no existían en el catálogo. */
    public function test_el_pie_muestra_las_especialidades_reales_del_catalogo(): void
    {
        \App\Models\Servicio::query()->update(['activo' => false]);
        \App\Models\Servicio::create(['nombre' => 'Especialidad Real Uno', 'activo' => true, 'orden' => 1]);
        \App\Models\Servicio::create(['nombre' => 'Especialidad Real Dos', 'activo' => true, 'orden' => 2]);

        $html = $this->get('/')->assertOk()->getContent();
        $pie = substr($html, strrpos($html, '<footer'));

        $this->assertStringContainsString('Especialidad Real Uno', $pie);
        $this->assertStringContainsString('Especialidad Real Dos', $pie);
        $this->assertStringNotContainsString('Resinas Biocompatibles', $pie);
        $this->assertStringNotContainsString('Extracciones Suaves', $pie);
    }

    /** 25/11/2026 (QA en producción): en celular el teléfono del inicio quedaba bajo el botón flotante de WhatsApp. */
    public function test_en_celular_el_telefono_del_inicio_va_debajo_del_boton(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // 01/12/2026: los dos botones van en columna (ancho completo) en celular y en fila desde 640 px.
        $this->assertMatchesRegularExpression('/class="[^"]*\bflex-col\b[^"]*\bsm:flex-row\b[^"]*">\s*<a[^>]*>Agendar cita<\/a>.*?data-hero-telefono/s', $html);
    }

    /**
     * 01/12/2026 (criterio de aceptación del rediseño): la primera pantalla dice la
     * duración de la valoración (del catálogo), el horario, la dirección y el
     * teléfono, sin datos fijos en la vista.
     */
    public function test_la_primera_pantalla_muestra_los_datos_que_busca_un_paciente(): void
    {
        \App\Models\Tratamiento::create(['nombre' => 'Valoración', 'categoria' => 'Diagnóstico', 'duracion_estimada' => 45, 'precio_referencia' => 300, 'activo' => true]);
        // La migración ya siembra la semana: solo el lunes abierto, un paciente a la vez.
        \App\Models\HorarioAtencion::query()->update(['abierto' => false]);
        \App\Models\HorarioAtencion::where('dia_semana', 1)->update(['abierto' => true, 'hora_apertura' => 9, 'hora_cierre' => 18, 'capacidad_simultanea' => 1]);

        $html = $this->get('/')->assertOk()->getContent();
        $datos = substr($html, strpos($html, 'data-datos-inicio'), 3000);

        $this->assertStringContainsString('45 minutos', $datos);
        $this->assertStringContainsString('Lunes de 9:00 a 18:00 hrs', $datos);
        $this->assertStringContainsString(e(config('dentissa.contacto.direccion')), $datos);
        $this->assertStringContainsString('Un paciente a la vez', $datos);
        $this->assertStringContainsString('Llamar · '.config('dentissa.contacto.telefono'), $html);
    }

    /** 01/12/2026: sin el tratamiento «Valoración» activo no se inventa una duración. */
    /**
     * 01/12/2026 (casos extremos): sin horario en Panel › Horarios la franja no inventa
     * uno (antes mostraba el texto fijo de la configuración y contradecía al pie).
     */
    public function test_sin_horario_configurado_la_franja_no_muestra_horario(): void
    {
        \App\Models\HorarioAtencion::query()->update(['abierto' => false]);

        $html = $this->get('/')->assertOk()->getContent();
        $datos = substr($html, strpos($html, 'data-datos-inicio'), 3000);

        $this->assertStringNotContainsString('Horario</dt>', $datos);
        // En CI el texto de respaldo viene vacío (.env.example); solo se compara si existe.
        if (filled(config('dentissa.contacto.horario_texto'))) {
            $this->assertStringNotContainsString(config('dentissa.contacto.horario_texto'), $datos);
        }
        $this->assertStringContainsString('Consulta disponibilidad al agendar', $html);
    }

    /** 01/12/2026 (casos extremos): con horarios distintos por día, solo el de hoy y el enlace a la semana. */
    public function test_con_horarios_distintos_la_franja_muestra_el_de_hoy(): void
    {
        $this->travelTo(now()->next('Wednesday')->setTime(8, 0));
        \App\Models\HorarioAtencion::query()->update(['abierto' => false]);
        \App\Models\HorarioAtencion::where('dia_semana', 1)->update(['abierto' => true, 'hora_apertura' => 8, 'hora_cierre' => 14]);
        \App\Models\HorarioAtencion::where('dia_semana', 3)->update(['abierto' => true, 'hora_apertura' => 10, 'hora_cierre' => 20]);

        $html = $this->get('/')->assertOk()->getContent();
        $datos = substr($html, strpos($html, 'data-datos-inicio'), 3000);

        $this->assertStringContainsString('Hoy de 10:00 a 20:00 hrs', $datos);
        $this->assertStringContainsString('data-ver-semana', $datos);
        $this->assertStringNotContainsString('Lunes de 8:00 a 14:00 hrs', $datos);
        // La semana completa sigue en el pie.
        $this->assertStringContainsString('Lunes de 8:00 a 14:00 hrs', $html);

        // Con un solo horario para toda la semana va completo y sin enlace.
        \App\Models\HorarioAtencion::where('dia_semana', 1)->update(['hora_apertura' => 10, 'hora_cierre' => 20]);
        \App\Models\HorarioAtencion::where('dia_semana', 3)->update(['abierto' => false]);
        $html = $this->get('/')->assertOk()->getContent();
        $datos = substr($html, strpos($html, 'data-datos-inicio'), 3000);
        $this->assertStringContainsString('Lunes de 10:00 a 20:00 hrs', $datos);
        $this->assertStringNotContainsString('data-ver-semana', $datos);
    }

    /** 01/12/2026 (casos extremos): iniciales solo con letras y total de opiniones con separador de miles. */
    public function test_opiniones_con_iniciales_de_letras_y_total_con_miles(): void
    {
        $paciente = \App\Models\Paciente::create(['nombre' => '😊 Ana', 'apellido' => 'Pérez', 'telefono' => '55 1234 5670', 'email' => 'ana@example.test']);
        \App\Models\Testimonio::create(['id_paciente' => $paciente->id, 'calificacion' => 5, 'comentario' => 'Muy buena atención en todo.', 'estado' => 'aprobado', 'fecha_publicacion' => now()]);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#aria-hidden="true">AP</span>#', $html);

        $vista = view('partials.portada-testimonios', [
            'testimonios' => collect(),
            'calificacion' => (object) ['promedio' => 4.2, 'total' => 1284],
            'errors' => new \Illuminate\Support\ViewErrorBag,
        ])->render();
        $this->assertStringContainsString('promedio de 1,284 opiniones', $vista);
    }

    public function test_sin_valoracion_en_el_catalogo_no_se_muestra_su_duracion(): void
    {
        \App\Models\Tratamiento::create(['nombre' => 'Valoración', 'categoria' => 'Diagnóstico', 'duracion_estimada' => 45, 'precio_referencia' => 300, 'activo' => false]);

        $this->get('/')->assertOk()
            ->assertSee('data-datos-inicio', false)
            ->assertDontSee('Primera valoración')
            ->assertDontSee('45 minutos');
    }

    /** 01/12/2026: la dirección "Retrato" usa su fuente local y no los rasgos genéricos de antes. */
    public function test_la_primera_pantalla_usa_la_fuente_local_y_no_los_rasgos_genericos(): void
    {
        $html = $this->get('/')->assertOk()
            ->assertSee('/fonts/schibsted-grotesk-latin-800-normal.woff2', false)
            ->assertDontSee('Atención humana y sin prisas')
            ->getContent();

        $desde = strpos($html, 'id="inicio"');
        $inicio = substr($html, $desde, strpos($html, '</section>', $desde) - $desde);
        $this->assertStringNotContainsString('eyebrow', $inicio);
        $this->assertStringNotContainsString('<em', $inicio);
        $this->assertStringNotContainsString('btn-brand', $inicio);
        $this->assertFileExists(public_path('fonts/schibsted-grotesk-latin-800-normal.woff2'));
    }

    /** 25/11/2026 (QA en producción): las fotos pesaban ~650 KB cada una (5 MB la portada). */
    public function test_las_fotos_de_la_portada_son_ligeras(): void
    {
        foreach (glob(public_path('images/dentissa/*.jpg')) as $foto) {
            $this->assertLessThan(150 * 1024, filesize($foto), basename($foto).' pesa más de 150 KB: comprímela antes de subirla.');
        }
    }

    /**
     * 26/11/2026: textos para pacientes, no de manual técnico, y el menú dice
     * «El consultorio» (la sección no tiene fotos de instalaciones).
     */
    public function test_la_filosofia_y_el_menu_hablan_en_lenguaje_de_paciente(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('El consultorio')
            ->assertDontSee('>Instalaciones<', false)
            ->assertSee('Tu cita empieza a tiempo:')
            ->assertSee('Instrumental estéril en cada consulta:')
            ->assertSee('Tu expediente, siempre a la mano:')
            ->assertDontSee('Bloqueo dinámico')
            ->assertDontSee('dentro del sistema de la clínica');
    }

    /** 01/12/2026 (dirección "Retrato"): «La doctora» sin texto de folleto, etiqueta con rayita ni palomitas verdes. */
    /**
     * 01/12/2026 (dirección "Retrato"): ninguna sección, de la primera pantalla a
     * Ubicación, lleva la etiqueta con rayita, títulos de folleto ni verde salvia.
     */
    public function test_las_secciones_de_la_portada_no_usan_los_rasgos_genericos(): void
    {
        \App\Models\PreguntaFrecuente::create(['pregunta' => '¿Atienden niños?', 'respuesta' => 'Sí.', 'activa' => true, 'orden' => 1]);
        // «Dónde estamos» solo sale con dirección; en CI la variable viene vacía (.env.example).
        config(['dentissa.contacto.direccion' => 'Blvd. Montebello 228, 78421 Pozos, S.L.P.']);

        $html = $this->get('/')->assertOk()
            ->assertSee('Opiniones de pacientes')
            ->assertSee('Tu primera visita')
            ->assertSee('Preguntas frecuentes')
            ->assertSee('Dónde estamos')
            ->assertDontSee('Sonrisas que hablan por nosotros')
            ->assertDontSee('Resolvemos tus dudas')
            ->assertDontSee('Un proceso claro desde el primer clic')
            ->assertDontSee('Visítanos en el consultorio')
            ->getContent();

        $desde = strpos($html, '<main>');
        $contenido = substr($html, $desde, strpos($html, 'id="agendar"') - $desde);
        $this->assertStringNotContainsString('class="eyebrow', $contenido);
        $this->assertStringNotContainsString('bg-sage', $contenido);
        $this->assertStringNotContainsString(' italic ', $contenido);
    }

    public function test_la_seccion_de_la_doctora_no_usa_los_rasgos_genericos(): void
    {
        $html = $this->get('/')->assertOk()
            ->assertSee('Cómo te atiende la doctora')
            ->assertDontSee('absoluta serenidad')
            ->assertDontSee('Nuestra Filosofía')
            ->assertDontSee('Directora Médica')
            ->getContent();

        $desde = strpos($html, 'id="nosotros"');
        $seccion = substr($html, $desde, strpos($html, '</section>', $desde) - $desde);
        $this->assertStringNotContainsString('eyebrow', $seccion);
        $this->assertStringNotContainsString('bg-sage', $seccion);
        $this->assertSame(3, substr_count($seccion, '<li'));
    }

    /** 26/11/2026: el menú "Contacto" caía en el formulario de opiniones porque dos elementos se llamaban "contacto". */
    public function test_cada_id_de_la_portada_es_unico_y_contacto_es_el_pie(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        preg_match_all('/\sid="([^"]+)"/', $html, $coincidencias);
        $repetidos = array_keys(array_filter(array_count_values($coincidencias[1]), fn ($veces) => $veces > 1));

        $this->assertSame([], $repetidos, 'IDs repetidos en la portada: '.implode(', ', $repetidos));
        $this->assertMatchesRegularExpression('/<footer id="contacto"/', $html);
    }

    /** 26/11/2026: el pie toma el correo de Configuración y el acceso del personal se llama igual que en el encabezado. */
    public function test_el_pie_usa_el_correo_configurado_y_el_mismo_acceso_del_personal(): void
    {
        config(['dentissa.contacto.correo' => 'citas@consultorio-prueba.mx']);

        $pie = str($this->get('/')->assertOk()->getContent())->after('<footer id="contacto"')->toString();

        $this->assertStringContainsString('mailto:citas@consultorio-prueba.mx', $pie);
        $this->assertStringNotContainsString('trabajout745@gmail.com', $pie);
        // 27/11/2026: sin los botones «WhatsApp» y «Acceso del personal» (este sigue en el
        // encabezado); WhatsApp queda como enlace de la lista y el aviso no se repite.
        $this->assertStringNotContainsString('Acceso del personal', $pie);
        $this->assertStringNotContainsString('rounded-full bg-sage-500 px-5', $pie);
        $this->assertStringContainsString('data-pie-whatsapp', $pie);
        $this->assertSame(1, substr_count($pie, '>Aviso de privacidad<'));
        $this->assertStringNotContainsString('Portal →', $pie);
        $this->assertSame(1, substr_count($pie, 'Atención con previa cita'));
    }

    /** 26/11/2026: textos en español (sin "&" ni mayúsculas a la inglesa), menú "La doctora" y "cita" en vez de "valoración". */
    public function test_los_textos_de_la_portada_siguen_el_estilo_del_espanol(): void
    {
        $html = $this->get('/')->assertOk()
            // 01/12/2026: el cierre ya no lleva la etiqueta «Reserva fácil y rápida».
            ->assertDontSee('Reserva fácil y rápida')
            ->assertSee('Agenda tu cita')
            ->assertSee('para tu cita en Dentissa')
            ->assertDontSee('para tu valoración en Dentissa')
            ->assertDontSee('La Clínica')
            ->getContent();

        $this->assertStringContainsString('href="#nosotros"', $html);
        $this->assertMatchesRegularExpression('/href="#nosotros"[^>]*>\s*La doctora/', $html);

        // Ningún "&" suelto en el texto visible (los de URLs van como &amp;).
        $texto = strip_tags(preg_replace('#<(script|style)\b.*?</\1>#s', '', $html));
        $this->assertDoesNotMatchRegularExpression('/\s&\s/', $texto);
    }

    /** 26/11/2026: el primer título de la página es el <h1> de la portada, no el del asistente. */
    public function test_el_primer_titulo_de_la_pagina_es_el_h1(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        preg_match('/<h[1-6]\b/', $html, $primero);
        $this->assertSame('<h1', $primero[0] ?? null);
        $this->assertStringContainsString('Dentissa Asistente', $html);
    }

    /** 26/11/2026: el formulario de opiniones va plegado y se abre solo si regresa con errores. */
    public function test_el_formulario_de_opiniones_va_plegado_salvo_con_errores(): void
    {
        $plegado = $this->get('/')->assertOk()
            ->assertSee('data-abrir-testimonio', false)
            ->assertSee('Escribir mi opinión')
            ->getContent();
        $this->assertMatchesRegularExpression('/<form id="formulario-testimonio" x-show="abierto"\s+x-cloak/', $plegado, 'Sin errores el formulario debe ir plegado');
        $this->assertStringContainsString('estrellas: 0, abierto: false', $plegado);

        // Envío real con datos incompletos: regresa a la portada con los errores en la sesión.
        $conErrores = $this->followingRedirects()
            ->post(route('testimonios.publico.store'), ['comentario' => 'corto'])
            ->assertOk()->getContent();
        $this->assertStringContainsString('estrellas: 0, abierto: true', $conErrores, 'Con errores el formulario debe abrirse');
        $this->assertDoesNotMatchRegularExpression('/<form id="formulario-testimonio" x-show="abierto"\s+x-cloak/', $conErrores, 'Con errores no lleva x-cloak');
    }

    /**
     * 26/11/2026: en celular WhatsApp se escondía al bajar.
     * 27/11/2026: un solo botón flotante («¿Necesitas ayuda?») con WhatsApp, llamar y el
     * asistente en su menú; se sigue escondiendo al bajar en celular.
     */
    public function test_un_solo_boton_flotante_con_whatsapp_llamar_y_asistente(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'data-boton-ayuda'));
        $this->assertStringNotContainsString('data-whatsapp-flotante', $html);

        $menu = str($html)->after('data-menu-ayuda')->before('data-boton-ayuda')->toString();
        $this->assertStringContainsString('https://wa.me/', $menu);
        $this->assertStringContainsString('href="'.config('dentissa.contacto.telefono_enlace').'"', $menu);
        $this->assertStringContainsString('Preguntar al asistente', $menu);

        $this->assertStringContainsString('@abrir-asistente.window', $html);
        $this->assertStringContainsString('window.innerWidth >= 640', $html);
    }
}
