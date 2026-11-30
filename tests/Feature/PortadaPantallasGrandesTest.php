<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pantallas grandes (27/11/2026, H-116): en 1920 px quedaban 344 px vacíos a cada
 * lado. Desde 1536 px (2xl) el sitio crece a 88rem (el teléfono en el encabezado se quitó a pedido del usuario).
 */
class PortadaPantallasGrandesTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_contenedores_crecen_en_pantallas_grandes(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // Ninguna sección se quedó en 1216 px fijos: todas crecen juntas, alineadas con el encabezado.
        $this->assertSame(0, preg_match_all('/max-w-7xl(?! 2xl:max-w-\[88rem\])/', $html));
        $this->assertGreaterThanOrEqual(8, substr_count($html, 'max-w-7xl 2xl:max-w-[88rem]'));
    }

    /** 27/11/2026: el usuario pidió quitar el teléfono del encabezado de escritorio. */
    public function test_el_encabezado_de_escritorio_no_lleva_telefono(): void
    {
        $this->get('/')->assertOk()->assertDontSee('data-telefono-encabezado', false);
    }
}
