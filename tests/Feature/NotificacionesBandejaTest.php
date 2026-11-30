<?php

namespace Tests\Feature;

use App\Enums\RolUsuario;
use App\Models\Cita;
use App\Models\NotificacionSistema;
use App\Models\Paciente;
use App\Models\Tratamiento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Bandeja de notificaciones (30/11/2026, H-118). */
class NotificacionesBandejaTest extends TestCase
{
    use RefreshDatabase;

    private function aviso(User $usuario, string $evento, array $datos = []): NotificacionSistema
    {
        return NotificacionSistema::create($datos + ['user_id' => $usuario->id, 'evento' => $evento, 'titulo' => 'Título '.$evento, 'mensaje' => 'Mensaje '.$evento]);
    }

    private function cita(array $datos = []): Cita
    {
        $paciente = Paciente::create(['nombre' => 'Valeria', 'apellido' => 'Sánchez', 'telefono' => '7551204411', 'email' => 'v@example.test']);

        return Cita::create($datos + ['id_paciente' => $paciente->id, 'fecha_hora' => '2030-01-15 11:00:00', 'duracion_estimada' => 30, 'estado' => 'confirmada']);
    }

    private function bandeja(User $usuario, array $filtros = []): string
    {
        $html = $this->actingAs($usuario)->get(route('notificaciones.index', $filtros))->assertOk()->getContent();

        return substr($html, strpos($html, '<main'), strpos($html, '</main>') - strpos($html, '<main'));
    }

    public static function perfiles(): array
    {
        return [[RolUsuario::SuperAdmin], [RolUsuario::Doctor], [RolUsuario::Asistente]];
    }

    #[DataProvider('perfiles')]
    public function test_cada_perfil_ve_paciente_tratamiento_y_solo_sus_avisos(RolUsuario $rol): void
    {
        $usuario = User::factory()->create(['rol' => $rol]);
        $tratamiento = Tratamiento::create(['nombre' => 'Resina de prueba', 'duracion_minutos' => 30, 'activo' => true]);
        $propio = $this->aviso($usuario, 'cancelada_paciente', ['id_cita' => $this->cita(['id_tratamiento' => $tratamiento->id])->id]);
        $this->aviso(User::factory()->create(), 'agendada', ['titulo' => 'Aviso ajeno']);

        $html = $this->bandeja($usuario);
        $this->assertStringContainsString('Valeria Sánchez', $html);
        $this->assertStringContainsString('Resina de prueba', $html);
        $this->assertStringContainsString('tel:7551204411', $html);
        $this->assertStringNotContainsString('Aviso ajeno', $html);
        $this->assertStringNotContainsString('estado=sistema', $html);

        $this->patch(route('notificaciones.atendida', $propio))->assertRedirect();
        $this->assertNotNull($propio->fresh()->atendida_en);
        $this->assertStringNotContainsString('data-bandeja-aviso', $this->bandeja($usuario, ['estado' => 'por_atender']));
    }

    public function test_lo_que_pide_accion_va_primero_aunque_sea_viejo(): void
    {
        $usuario = User::factory()->create(['rol' => RolUsuario::SuperAdmin]);
        $viejo = $this->aviso($usuario, 'cancelada', ['titulo' => 'Urgente viejo']);
        $viejo->forceFill(['created_at' => now()->subMonth()])->save();
        for ($i = 0; $i < 60; $i++) {
            $this->aviso($usuario, 'confirmada');
        }

        $html = $this->bandeja($usuario);
        $this->assertStringContainsString('Urgente viejo', $html);
        $this->assertLessThan(strpos($html, 'data-bandeja-grupo="Hoy"'), strpos($html, 'Urgente viejo'));
    }

    public function test_los_filtros_y_un_aviso_sin_cita(): void
    {
        $usuario = User::factory()->create(['rol' => RolUsuario::SuperAdmin]);
        $this->aviso($usuario, 'respaldo_fallido', ['leida_en' => now()]);
        $this->aviso($usuario, 'confirmada', ['id_cita' => $this->cita()->id]);

        foreach (['sistema' => 'respaldo_fallido', 'por_atender' => 'respaldo_fallido', 'citas' => 'confirmada', 'pendientes' => 'confirmada'] as $estado => $evento) {
            $html = $this->bandeja($usuario, ['estado' => $estado]);
            $this->assertSame(1, substr_count($html, 'data-bandeja-aviso='), $estado);
            $this->assertStringContainsString('Título '.$evento, $html, $estado);
        }
    }

    public function test_por_atender_y_sin_leer_no_se_confunden(): void
    {
        $usuario = User::factory()->create(['rol' => RolUsuario::SuperAdmin]);
        $this->aviso($usuario, 'confirmada');
        $html = $this->bandeja($usuario);

        $this->assertStringContainsString('Sin leer', $html);
        $this->assertStringNotContainsString('Total de avisos', $html);
        $this->assertStringNotContainsString('>Pendientes', $html);
        $this->assertStringNotContainsString('data-bandeja-grupo="Por atender"', $html);
    }
}
