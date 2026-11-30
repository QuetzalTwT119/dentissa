<?php

namespace Tests\Feature;

use App\Enums\EstadoCita;
use App\Enums\RolUsuario;
use App\Mail\CitaNotificacion;
use App\Mail\RecordatorioCita;
use App\Models\Cita;
use App\Models\Paciente;
use App\Models\Servicio;
use App\Models\Tratamiento;
use App\Models\User;
use App\Services\NotificacionService;
use App\Services\PaseCitaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Pase con QR del paciente. Cita: jueves 10 ene 2030, 09:00 a 10:00. */
class PaseCitaTest extends TestCase
{
    use RefreshDatabase;

    private Cita $cita;

    private PaseCitaService $pases;

    private string $token = 'token-de-prueba';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2030-01-09 10:00:00');
        $servicio = Servicio::create(['nombre' => 'Odontología General', 'orden' => 1, 'activo' => true]);
        $tratamiento = Tratamiento::create(['nombre' => 'Limpieza Dental', 'duracion_estimada' => 60, 'activo' => true]);
        $paciente = Paciente::create(['nombre' => 'Ana', 'apellido' => 'Prueba', 'telefono' => '5512345678', 'email' => 'ana@example.test']);
        $this->cita = Cita::create([
            'id_paciente' => $paciente->id, 'id_servicio' => $servicio->id, 'id_tratamiento' => $tratamiento->id,
            'fecha_hora' => '2030-01-10 09:00', 'duracion_estimada' => 60, 'estado' => EstadoCita::Confirmada,
        ]);
        $this->pases = app(PaseCitaService::class);

        User::factory()->create(['rol' => RolUsuario::Asistente, 'activo' => true])->forceFill([
            'app_token' => hash('sha256', $this->token),
            'app_token_expira_en' => '2031-01-01',
        ])->save();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_abre_la_puerta_y_guarda_la_entrada_sin_la_firma(): void
    {
        Carbon::setTestNow('2030-01-10 08:30:00');

        $this->escanear($this->pases->codigo($this->cita))->assertOk()
            ->assertJson(['ok' => true, 'tipo' => 'PACIENTE', 'nombre' => 'Ana Prueba']);

        $this->assertTrue(Cache::get('iot_abrir_puerta'));
        $this->assertDatabaseHas('iot_aperturas_puerta', ['origen' => 'QR_PACIENTE', 'codigo_qr' => 'DENTISSA-CITA:'.$this->cita->id, 'nombre_mostrar' => 'Ana Prueba']);
        $this->assertDatabaseHas('iot_auditoria_staff', ['categoria' => 'QR_PACIENTE', 'usuario_nombre' => 'Ana Prueba']);
    }

    public function test_sin_sesion_del_personal_no_abre(): void
    {
        Carbon::setTestNow('2030-01-10 08:30:00');

        $this->postJson('/api/iot/puerta/abrir', ['codigo_qr' => $this->pases->codigo($this->cita)])->assertUnauthorized();
        $this->assertNull(Cache::get('iot_abrir_puerta'));
    }

    public function test_respeta_el_horario_en_sus_limites(): void
    {
        foreach (['2030-01-10 08:29:59' => 422, '2030-01-10 08:30:00' => 200, '2030-01-10 09:59:59' => 200, '2030-01-10 10:00:01' => 422] as $hora => $estado) {
            Cache::flush();
            Carbon::setTestNow($hora);
            $this->escanear($this->pases->codigo($this->cita))->assertStatus($estado);
        }
    }

    public function test_rechaza_un_codigo_alterado_o_de_otra_cita(): void
    {
        Carbon::setTestNow('2030-01-10 09:00:00');
        $otra = $this->cita->replicate();
        $otra->save();
        $firma = explode(':', $this->pases->codigo($this->cita))[2];

        foreach (["DENTISSA-CITA:{$otra->id}:{$firma}", "DENTISSA-CITA:{$this->cita->id}:".str_repeat('0', 40), 'DENTISSA-CITA:99999:'.$firma, 'DENTISSA-CITA:', "DENTISSA-CITA:{$this->cita->id}:{$firma}x"] as $codigo) {
            $this->escanear($codigo)->assertStatus(422);
        }
        $this->assertNull(Cache::get('iot_abrir_puerta'));
    }

    public function test_al_reagendar_el_codigo_anterior_deja_de_servir(): void
    {
        $viejo = $this->pases->codigo($this->cita);
        $this->cita->update(['fecha_hora' => '2030-01-10 09:15']);
        Carbon::setTestNow('2030-01-10 09:15:00');

        $this->escanear($viejo)->assertStatus(422);
        $this->escanear($this->pases->codigo($this->cita))->assertOk();
    }

    public function test_una_cita_cancelada_atendida_o_con_inasistencia_no_abre(): void
    {
        Carbon::setTestNow('2030-01-10 09:00:00');

        foreach ([EstadoCita::Cancelada, EstadoCita::Completada, EstadoCita::NoAsistio] as $estado) {
            $this->cita->update(['estado' => $estado]);
            $this->escanear($this->pases->codigo($this->cita))->assertStatus(422);
        }
    }

    public function test_una_cita_en_curso_que_se_alarga_abre_solo_ese_dia(): void
    {
        $this->cita->update(['estado' => EstadoCita::EnCurso]);
        Carbon::setTestNow('2030-01-10 11:00:00');
        $this->escanear($this->pases->codigo($this->cita))->assertOk();
        Cache::flush();
        Carbon::setTestNow('2030-01-11 09:00:00');
        $this->escanear($this->pases->codigo($this->cita))->assertStatus(422);
    }

    public function test_la_misma_lectura_seguida_no_abre_dos_veces(): void
    {
        Carbon::setTestNow('2030-01-10 09:00:00');
        $this->escanear($this->pases->codigo($this->cita))->assertOk();
        $this->escanear($this->pases->codigo($this->cita))->assertStatus(422);
        $this->assertDatabaseCount('iot_aperturas_puerta', 1);
    }

    public function test_la_imagen_exige_enlace_firmado_y_la_pagina_ya_no_existe(): void
    {
        $this->get("/cita/{$this->cita->id}/pase")->assertNotFound();
        $this->get("/cita/{$this->cita->id}/pase.png")->assertForbidden();

        $imagen = $this->get($this->pases->urlImagen($this->cita))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame('image/png', getimagesizefromstring($imagen->getContent())['mime']);

        $this->cita->update(['estado' => EstadoCita::Cancelada]);
        $this->get($this->pases->urlImagen($this->cita))->assertNotFound();
    }

    public function test_otro_dispositivo_ve_la_entrada_en_cuanto_ocurre(): void
    {
        Carbon::setTestNow('2030-01-10 09:00:00');
        // La app ya consultaba (queda en caché) antes de que entrara el paciente.
        $this->withToken($this->token)->getJson('/api/iot/estado')->assertOk()->assertJsonPath('entradas_qr_paciente_hoy', 0);

        $this->escanear($this->pases->codigo($this->cita))->assertOk();
        $this->withToken($this->token)->getJson('/api/iot/estado')->assertOk()
            ->assertJsonPath('entradas_qr_paciente_hoy', 1)
            ->assertJsonPath('ultimas_entradas.0.nombre', 'Ana Prueba')
            ->assertJsonPath('ultimas_entradas.0.origen', 'QR_PACIENTE');

        Carbon::setTestNow('2030-01-11 09:00:00');
        $this->withToken($this->token)->getJson('/api/iot/estado')->assertJsonPath('entradas_qr_paciente_hoy', 0)->assertJsonPath('ultimas_entradas', []);
    }

    public function test_tambien_cuenta_el_boton_y_el_qr_del_personal_pero_no_un_rechazo(): void
    {
        Carbon::setTestNow('2030-01-10 09:00:00');
        $usuario = User::where('app_token', hash('sha256', $this->token))->sole();
        $minuto = intdiv(time(), 60);
        $firma = str_pad(strtoupper(dechex(($usuario->id * 7919 + $minuto * 104729) & 0xFFFFFFFF)), 8, '0', STR_PAD_LEFT);

        $this->escanear('DESCONOCIDO')->assertStatus(422);
        $this->escanear('MANUAL_APP')->assertOk();
        $this->escanear("DENTISSA-STAFF:{$usuario->id}:ASISTENTE:{$minuto}:{$firma}")->assertOk();

        $this->withToken($this->token)->getJson('/api/iot/estado')
            ->assertJsonPath('entradas_qr_paciente_hoy', 0)
            ->assertJsonPath('entradas_qr_staff_hoy', 1)
            ->assertJsonPath('aperturas_manual_app_hoy', 1);
        $this->assertDatabaseCount('iot_aperturas_puerta', 2);
        $this->assertDatabaseHas('iot_auditoria_staff', ['categoria' => 'APP_MANUAL', 'origen' => 'MANUAL']);
    }

    public function test_llega_por_whatsapp_con_imagen_y_tambien_por_correo(): void
    {
        $this->whatsapp(true);
        Mail::fake();

        app(NotificacionService::class)->citaConfirmada($this->cita->load('paciente'));

        Http::assertSent(fn (Request $r) => $r['template']['name'] === 'cita_pase'
            && $r['template']['components'][0]['type'] === 'header'
            && str_contains($r['template']['components'][0]['parameters'][0]['image']['link'], 'pase.png'));
        Mail::assertSent(CitaNotificacion::class, fn ($correo) => $correo->hasTo('ana@example.test') && $correo->cita?->is($this->cita));
        $this->assertDatabaseHas('notificaciones', ['id_cita' => $this->cita->id, 'tipo' => 'whatsapp']);
        $this->assertDatabaseHas('notificaciones', ['id_cita' => $this->cita->id, 'tipo' => 'email']);
    }

    public function test_sin_plantilla_aprobada_no_intenta_el_pase_por_whatsapp(): void
    {
        $this->whatsapp(false);
        Mail::fake();

        app(NotificacionService::class)->citaConfirmada($this->cita->load('paciente'));

        Http::assertSentCount(1);
        Mail::assertSent(CitaNotificacion::class, 1);
    }

    public function test_al_cancelar_no_se_manda_pase(): void
    {
        $this->whatsapp(true);
        Mail::fake();
        $this->cita->update(['estado' => EstadoCita::Cancelada]);

        app(NotificacionService::class)->citaCancelada($this->cita->load('paciente'));

        Http::assertSentCount(1);
        Mail::assertNothingSent();
    }

    public function test_los_dos_correos_llevan_el_qr_incrustado(): void
    {
        foreach ([new CitaNotificacion('Título', 'Mensaje', $this->cita), new RecordatorioCita($this->cita, 'Título', 'Mensaje')] as $correo) {
            $enviado = Mail::to('ana@example.test')->send($correo)->getOriginalMessage();
            $adjuntos = $enviado->getAttachments();

            // Uno incrustado y otro como archivo, más la versión de texto.
            $this->assertCount(2, $adjuntos);
            $this->assertContains('codigo-qr-dentissa.png', array_map(fn ($a) => $a->getFilename(), $adjuntos));
            $this->assertStringContainsString('codigo-qr-dentissa.png', $enviado->getTextBody());
            $this->assertStringNotContainsString('/pase', $enviado->getHtmlBody());
            $this->assertSame('image', $adjuntos[0]->getMediaType());
            $this->assertSame($this->pases->png($this->cita), $adjuntos[0]->getBody());
            $this->assertStringContainsString('cid:', $enviado->getHtmlBody());
        }
    }

    private function whatsapp(bool $conPase): void
    {
        config()->set([
            'dentissa.whatsapp.phone_number_id' => '1',
            'dentissa.whatsapp.access_token' => 'prueba',
            'dentissa.whatsapp.plantilla_pase' => $conPase ? 'cita_pase' : null,
        ]);
        Http::fake(['https://graph.facebook.com/*' => Http::response(['messages' => []])]);
    }

    private function escanear(string $codigo): TestResponse
    {
        return $this->withToken($this->token)->postJson('/api/iot/puerta/abrir', ['codigo_qr' => $codigo]);
    }
}
