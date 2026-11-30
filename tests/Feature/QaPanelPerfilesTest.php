<?php

namespace Tests\Feature;

use App\Enums\RolUsuario;
use App\Models\Paciente;
use App\Models\User;
use App\Support\Telefono;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * QA-48 del panel por perfil (27/11/2026, H-117).
 */
class QaPanelPerfilesTest extends TestCase
{
    use RefreshDatabase;

    public function test_telefono_legible_con_formato_3_3_4(): void
    {
        $this->assertSame('555 010 0001', Telefono::legible('5550100001'));
        $this->assertSame('755 113 1833', Telefono::legible('755 113 1833'));
        $this->assertSame('—', Telefono::legible(null));
        $this->assertSame('+1 202 555', Telefono::legible('+1 202 555'));
    }

    public function test_las_listas_muestran_el_telefono_con_formato(): void
    {
        $admin = User::factory()->create(['rol' => RolUsuario::SuperAdmin, 'telefono' => '7559990000']);
        Paciente::create(['nombre' => 'Ana', 'apellido' => 'Prueba', 'telefono' => '5550100001', 'email' => 'ana@example.test']);

        $this->actingAs($admin)->get(route('admin.pacientes.index'))->assertOk()
            ->assertSee('555 010 0001')->assertDontSee('5550100001');
        $this->actingAs($admin)->get(route('admin.usuarios.index'))->assertOk()
            ->assertSee('755 999 0000');
    }

    public function test_un_solo_nombre_especialidad_en_el_panel(): void
    {
        $admin = User::factory()->create(['rol' => RolUsuario::SuperAdmin]);

        $this->actingAs($admin)->get(route('admin.servicios.index'))->assertOk()
            ->assertSee('Nueva especialidad')->assertDontSee('Nuevo servicio');
        $this->actingAs($admin)->get(route('citas.create'))->assertOk()
            ->assertSee('Selecciona una especialidad')->assertDontSee('Selecciona un servicio');
    }

    public function test_el_inicio_de_la_asistente_no_promete_el_contenido_de_la_clinica(): void
    {
        $asistente = User::factory()->create(['rol' => RolUsuario::Asistente]);
        $admin = User::factory()->create(['rol' => RolUsuario::SuperAdmin]);

        $this->actingAs($asistente)->get(route('dashboard'))->assertOk()
            ->assertSee('Atiende la agenda y los pacientes del consultorio')
            ->assertDontSee('contenido de la clínica');
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()
            ->assertSee('contenido de la clínica');
    }

    public function test_la_pagina_403_no_habla_de_recurso_clinico(): void
    {
        $asistente = User::factory()->create(['rol' => RolUsuario::Asistente]);

        $this->actingAs($asistente)->get(route('admin.usuarios.index'))->assertForbidden()
            ->assertSee('Tu cuenta no tiene permiso para abrir esta sección.')
            ->assertDontSee('recurso clínico');
    }

    public function test_los_buscadores_tienen_ejemplos_cortos(): void
    {
        $admin = User::factory()->create(['rol' => RolUsuario::SuperAdmin]);

        $this->actingAs($admin)->get(route('citas.index'))->assertOk()->assertSee('placeholder="Paciente o teléfono…"', false);
        $this->actingAs($admin)->get(route('admin.pacientes.index'))->assertOk()->assertSee('placeholder="Nombre o teléfono…"', false);
    }
}
