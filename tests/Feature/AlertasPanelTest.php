<?php

namespace Tests\Feature;

use App\Enums\RolUsuario;
use App\Models\Cita;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Alertas del panel y cita recién cambiada (30/11/2026, H-119). */
class AlertasPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_al_atender_se_ve_de_quien_es_la_cita_y_se_resalta_solo_su_renglon(): void
    {
        $this->travelTo('2026-11-25 12:00:00');
        $usuario = User::factory()->create(['rol' => RolUsuario::SuperAdmin]);
        $paciente = Paciente::create(['nombre' => 'Valeria', 'apellido' => 'Sánchez', 'telefono' => '7551204411', 'email' => 'v@example.test']);
        [$cita] = collect(['10:00', '11:00'])->map(fn ($hora) => Cita::create([
            'id_paciente' => $paciente->id, 'fecha_hora' => "2026-11-25 {$hora}:00", 'duracion_estimada' => 30, 'estado' => 'confirmada',
        ]));
        $agenda = route('citas.index', ['fecha' => '2026-11-25']);

        $html = $this->actingAs($usuario)->from($agenda)->followingRedirects()
            ->patch(route('citas.complete', $cita))->assertOk()
            ->assertSee('Cita marcada como atendida.')
            ->assertSee('Valeria Sánchez · 25/11/2026, 10:00')
            ->getContent();

        $this->assertSame(1, preg_match_all('/data-cita="(\d+)"\s+data-cita-resaltada/', $html, $filas));
        $this->assertSame((string) $cita->id, $filas[1][0]);

        // Al volver a entrar ya no queda el aviso ni el color.
        $this->get($agenda)->assertOk()->assertDontSee('data-cita-resaltada', false)->assertDontSee('data-aviso-sesion', false);
    }

    public function test_el_exito_se_va_solo_y_el_error_se_queda(): void
    {
        $this->actingAs(User::factory()->create(['rol' => RolUsuario::SuperAdmin]));

        $this->withSession(['success' => 'Guardado.'])->get(route('citas.index'))
            ->assertSee('role="status"', false)->assertSee('restante -= ahora - antes', false);

        $this->withSession(['success' => null, 'error' => '<b>No se pudo.</b>'])->get(route('citas.index'))
            ->assertSee('data-aviso-sesion="error"', false)
            ->assertSee('&lt;b&gt;No se pudo.', false)
            ->assertDontSee('restante -= ahora - antes', false);
    }
}
