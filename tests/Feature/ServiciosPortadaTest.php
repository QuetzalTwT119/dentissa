<?php

namespace Tests\Feature;

use App\Models\Servicio;
use App\Models\Tratamiento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Carrusel de especialidades de la portada ("Fila"): sale de la base de
 * datos, distingue lo que se agenda en línea de lo que se agenda por
 * teléfono y lleva a la agenda con la especialidad ya elegida.
 */
class ServiciosPortadaTest extends TestCase
{
    use RefreshDatabase;

    private function servicio(string $nombre, int $orden, array $tratamientos = [], array $extra = []): Servicio
    {
        $servicio = Servicio::create($extra + ['nombre' => $nombre, 'orden' => $orden, 'activo' => true]);

        foreach ($tratamientos as $i => [$tratamiento, $activo]) {
            $servicio->tratamientos()->attach(
                Tratamiento::create(['nombre' => $tratamiento, 'duracion_estimada' => 30, 'activo' => $activo])->id,
                ['orden' => $i + 1],
            );
        }

        return $servicio;
    }

    public function test_muestra_las_especialidades_activas_en_un_carrusel_con_su_forma_de_agendar(): void
    {
        $general = $this->servicio('Odontología General', 1, [['Valoración', true], ['Limpieza Dental', true]]);
        $ortodoncia = $this->servicio('Ortodoncia', 2);
        $periodoncia = $this->servicio('Periodoncia', 3, [['Raspado', false]]); // solo un tratamiento inactivo
        $this->servicio('Oculta', 4, [], ['activo' => false]);

        $this->get('/')
            ->assertOk()
            ->assertSee('x-data="carruselServicios"', false)
            ->assertSeeInOrder(['Odontología General', 'Ortodoncia', 'Periodoncia'])
            ->assertDontSee('Oculta')
            // En línea: lleva a la agenda con la especialidad elegida.
            ->assertSee(route('citas.publica.create', ['servicio' => $general->id]), false)
            ->assertSee('Ver 2 tratamientos y agendar')
            // Sin tratamientos activos: por teléfono.
            ->assertSee('Agenda por teléfono')
            ->assertDontSee(route('citas.publica.create', ['servicio' => $ortodoncia->id]), false)
            ->assertDontSee(route('citas.publica.create', ['servicio' => $periodoncia->id]), false)
            ->assertSee(config('dentissa.contacto.telefono_enlace'), false)
            // El catálogo de ejemplo solo aparece cuando no hay especialidades.
            ->assertDontSee('Más solicitado');
    }

    public function test_con_pocas_especialidades_no_muestra_controles_inutiles_ni_menciona_el_telefono(): void
    {
        // Catálogo real de la clínica (ServiciosTratamientosSeeder): 2 especialidades, ambas en línea.
        $this->servicio('Odontología General', 1, [['Valoración', true]]);
        $this->servicio('Odontología Estética', 2, [['Blanqueamiento Dental', true]]);

        $this->get('/')
            ->assertOk()
            ->assertSee('carrusel-pista--pocas', false)
            ->assertSee('x-show="posiciones > 1"', false)
            ->assertDontSee('Agenda por teléfono')
            ->assertDontSee('las demás las agendamos contigo por teléfono');
    }

    public function test_la_etiqueta_por_telefono_se_lee_sobre_cualquier_foto(): void
    {
        $this->servicio('Odontología General', 1, [['Valoración', true]]);
        $this->servicio('Periodoncia', 2);
        $this->servicio('Ortodoncia', 3);

        // Antes: texto blanco sobre blanco al 15 % (ilegible en fotos claras).
        // 01/12/2026: la etiqueta ya no va encima de la foto, sino debajo, sobre blanco.
        $html = $this->get('/')
            ->assertOk()
            ->assertSee('Agenda por teléfono')
            ->assertDontSee('bg-white/15 text-white', false)
            ->assertDontSee('carrusel-pista--pocas', false)
            ->assertSee('las demás las agendamos contigo por teléfono')
            ->getContent();

        // La etiqueta va después de la foto (no superpuesta), dentro de la tarjeta y en texto oscuro.
        $this->assertMatchesRegularExpression('#foto-servicio[^>]*>.*?</span>\s*<div[^>]*>\s*<span[^>]*text-muted[^>]*data-forma-agendar>Agenda por teléfono#s', $html);
    }

    /** 01/12/2026: «¿No sabes cuál elegir?» abre la agenda con la valoración del catálogo. */
    public function test_ofrece_la_valoracion_a_quien_no_sabe_que_tratamiento_elegir(): void
    {
        $this->servicio('Odontología General', 1, [['Valoración', true], ['Limpieza Dental', true]]);
        $valoracion = Tratamiento::where('nombre', 'Valoración')->first();

        $this->get('/')
            ->assertOk()
            ->assertSee('data-ayuda-valoracion', false)
            ->assertSee('¿No sabes cuál elegir?')
            ->assertSee('Agenda una valoración de 30 minutos')
            ->assertSee(route('citas.publica.create', ['tratamiento' => $valoracion->id]), false);
    }

    public function test_sin_valoracion_activa_no_ofrece_la_ayuda_para_elegir(): void
    {
        $this->servicio('Odontología General', 1, [['Valoración', false], ['Limpieza Dental', true]]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('data-ayuda-valoracion', false)
            ->assertDontSee('¿No sabes cuál elegir?');
    }

    /** 01/12/2026 (dirección "Retrato"): sin etiqueta con rayita ni texto de folleto en Tratamientos. */
    public function test_la_seccion_de_tratamientos_no_usa_los_rasgos_genericos(): void
    {
        $this->servicio('Odontología General', 1, [['Valoración', true]]);

        $html = $this->get('/')->assertOk()
            ->assertSeeInOrder(['id="titulo-servicios"', 'Tratamientos'], false)
            ->assertDontSee('Cuidado Especializado')
            ->assertDontSee('salud y armonía')
            ->assertDontSee('Sesiones programadas con tiempo y dedicación')
            ->getContent();

        $desde = strpos($html, 'id="servicios"');
        $seccion = substr($html, $desde, strpos($html, '</section>', $desde) - $desde);
        $this->assertStringNotContainsString('eyebrow', $seccion);
        $this->assertStringNotContainsString('bg-gradient-to-t', $seccion);
    }

    public function test_usa_la_foto_y_la_descripcion_de_la_clinica_o_las_aprobadas(): void
    {
        $this->servicio('Ortodoncia', 1);
        $this->servicio('Endodoncia', 2, [], ['imagen' => 'servicios/conductos.jpg', 'descripcion' => 'Texto propio de la clínica.']);

        $this->get('/')
            ->assertOk()
            ->assertSee(asset('images/dentissa/ortodoncia.jpg'), false)
            ->assertSee('Alineación dental con brackets estéticos y alineadores invisibles de precisión.')
            ->assertSee('/storage/servicios/conductos.jpg', false)
            ->assertSee('Texto propio de la clínica.')
            ->assertDontSee('Terapia de conductos radiculares');
    }

    public function test_la_agenda_abre_con_la_especialidad_elegida_solo_si_se_puede_agendar(): void
    {
        $general = $this->servicio('Odontología General', 1, [['Valoración', true]]);
        $ortodoncia = $this->servicio('Ortodoncia', 2);

        $this->get(route('citas.publica.create', ['servicio' => $general->id]))
            ->assertOk()
            ->assertSee('idServicio: '.$general->id.',', false);

        foreach ([$ortodoncia->id, 9999, 'abc'] as $valor) {
            $this->get(route('citas.publica.create', ['servicio' => $valor]))
                ->assertOk()
                ->assertSee("idServicio: '',", false);
        }
    }
}
