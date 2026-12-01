<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImagenesPublicasTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_recursos_visuales_publicos_aprobados_existen(): void
    {
        $imagenes = config('dentissa.imagenes');

        $this->assertNotEmpty($imagenes['hero']);

        foreach ([$imagenes['hero'], ...array_values($imagenes['servicios'])] as $ruta) {
            $this->assertFileExists(public_path($ruta));
        }
    }

    public function test_la_portada_muestra_el_catalogo_visual_base_si_aun_no_hay_servicios(): void
    {
        // 01/12/2026: sin especialidades ya no hay catálogo de ejemplo con datos
        // inventados ("Más solicitado", "1.5 horas"); solo cómo agendar.
        $this->get('/')
            ->assertOk()
            ->assertSee('data-servicios-vacio', false)
            ->assertSee('Pronto verás aquí las especialidades del consultorio.')
            ->assertSee('Valoración Integral')
            ->assertDontSee('Más solicitado')
            ->assertDontSee('/images/ilustraciones/esterilizacion.svg');
    }

    /** 25/11/2026: sin fotos de marca ni de "boutique" (el consultorio no vende productos). */
    public function test_la_portada_usa_ilustraciones_y_no_las_fotos_de_marca(): void
    {
        foreach (['esterilizacion', 'consultorio', 'sala-espera', 'recordatorio'] as $nombre) {
            $this->assertFileExists(public_path("images/ilustraciones/{$nombre}.svg"));
        }

        // 01/12/2026 (dirección "Retrato"): la portada ya no usa ilustraciones planas.
        $html = $this->get('/')->assertOk()
            ->assertDontSee('/images/ilustraciones/', false)
            ->assertDontSee('Boutique')
            ->assertDontSee('Uniforme')
            ->getContent();

        foreach (['2', '3', '4', '6'] as $foto) {
            $this->assertStringNotContainsString("/images/{$foto}.jpg", $html);
        }
    }

    public function test_la_portada_y_la_agenda_describen_los_tratamientos_reales_de_la_clinica(): void
    {
        $this->get('/')
            ->assertOk()
            // 01/12/2026: sin catálogo ya no se listan tratamientos con duraciones de
            // ejemplo; los reales salen de la base de datos (ServiciosPortadaTest).
            ->assertDontSee('1.5 horas')
            ->assertDontSee('Extracción cuidadosa')
            ->assertDontSee('Hasta 2 horas')
            ->assertDontSee('Información por confirmar</h3>', false);

        $this->get(route('citas.publica.create'))
            ->assertOk()
            ->assertSee('Valoración, limpieza dental, retiro de caries y extracciones para toda la familia.')
            ->assertDontSee('carillas estéticas');
    }
}
