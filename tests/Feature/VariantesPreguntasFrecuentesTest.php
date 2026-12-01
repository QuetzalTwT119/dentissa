<?php

namespace Tests\Feature;

use App\Models\PreguntaFrecuente;
use Database\Seeders\DemoDatosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * 01/12/2026: variantes de las preguntas frecuentes, una frase por renglón.
 * Cada consulta es una forma real en que un paciente escribiría la duda.
 */
class VariantesPreguntasFrecuentesTest extends TestCase
{
    use RefreshDatabase;

    private const RESPUESTAS = [
        'cuenta' => ['¿Necesito cuenta para agendar?', 'No. Eliges tratamiento, fecha y hora, dejas tus datos y listo.'],
        'horario' => ['¿Cuál es el horario de atención?', 'De lunes a viernes de 8:00 a 18:00 y sábados de 9:00 a 14:00.'],
        'cancelar' => ['¿Cómo cancelo o cambio mi cita?', 'Desde el recordatorio de WhatsApp puedes confirmar, cancelar o pedir otro horario con un toque.'],
        'pago' => ['¿Qué formas de pago aceptan?', 'Efectivo, tarjeta y transferencia.'],
        'valoracion' => ['¿La valoración tiene costo?', 'Sí, la valoración cuesta $300 e incluye la revisión completa y tu plan de tratamiento.'],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $orden = 1;
        foreach (self::RESPUESTAS as $clave => [$pregunta, $respuesta]) {
            PreguntaFrecuente::create([
                'pregunta' => $pregunta,
                'respuesta' => $respuesta,
                'variantes' => DemoDatosSeeder::VARIANTES_FAQ[$clave],
                'activa' => true,
                'orden' => $orden++,
            ]);
        }
    }

    private function responder(string $consulta): string
    {
        return $this->postJson(route('asistente-paciente.responder'), [
            'consulta' => $consulta,
            'conversacion_id' => fake()->uuid(),
        ])->assertOk()->json('respuesta');
    }

    public function test_las_variantes_van_una_por_renglon_y_sin_palabras_de_urgencia(): void
    {
        foreach (DemoDatosSeeder::VARIANTES_FAQ as $clave => $variantes) {
            $this->assertStringNotContainsString(',', $variantes, "Las variantes de {$clave} deben ir una por renglón, no separadas por comas.");
            $this->assertGreaterThanOrEqual(10, count(explode("\n", $variantes)), "{$clave} necesita al menos 10 variantes.");
            $this->assertDoesNotMatchRegularExpression('/duele|dolor|hinch|inflam|sangr|golpe|urgencia/u', $variantes);
        }
    }

    /** @return array<string, array{string, string}> */
    public static function consultasReales(): array
    {
        return [
            'registro' => ['¿tengo que registrarme para agendar?', 'cuenta'],
            'sin cuenta' => ['se puede agendar sin cuenta', 'cuenta'],
            'usuario' => ['necesito usuario y contraseña?', 'cuenta'],
            'abren' => ['a que hora abren', 'horario'],
            'cierran' => ['¿A qué hora cierran?', 'horario'],
            'sábados' => ['¿abren los sabados?', 'horario'],
            'domingos' => ['atienden los domingos?', 'horario'],
            'qué días' => ['que dias atienden', 'horario'],
            'cancelar' => ['quiero cancelar mi cita', 'cancelar'],
            'cambiar fecha' => ['como cambio la fecha de mi cita', 'cancelar'],
            'reagendar' => ['necesito reagendar mi cita', 'cancelar'],
            'no podré ir' => ['no voy a poder ir a mi cita', 'cancelar'],
            'tarjeta' => ['¿aceptan tarjeta?', 'pago'],
            'saludo y tarjeta' => ['Hola buenas tardes, ¿aceptan tarjeta?', 'pago'],
            'transferencia' => ['puedo pagar con transferencia', 'pago'],
            'efectivo' => ['solo pago en efectivo?', 'pago'],
            'métodos' => ['que metodos de pago tienen', 'pago'],
            'crédito' => ['aceptan tarjeta de credito', 'pago'],
            'costo consulta' => ['cuanto cuesta la consulta', 'valoracion'],
            'precio valoración' => ['precio de la valoracion', 'valoracion'],
            'consulta gratis' => ['la consulta es gratis?', 'valoracion'],
            'primera consulta' => ['cobran la primera consulta?', 'valoracion'],
            'con faltas' => ['cuanto questa la valoracion', 'valoracion'],
        ];
    }

    #[DataProvider('consultasReales')]
    public function test_cada_forma_real_de_preguntar_encuentra_su_respuesta(string $consulta, string $esperada): void
    {
        $this->assertSame(self::RESPUESTAS[$esperada][1], $this->responder($consulta));
    }

    /** Lo que no está en las preguntas frecuentes no debe responderse con una ajena. */
    public function test_no_responde_con_una_pregunta_ajena(): void
    {
        $respuestasAprobadas = array_column(self::RESPUESTAS, 1);

        foreach ([
            'cuanto cuesta la limpieza',
            'aceptan meses sin intereses',
            'cuanto cuesta el blanqueamiento',
            'atienden niños pequeños',
        ] as $consulta) {
            $this->assertNotContains($this->responder($consulta), $respuestasAprobadas, "«{$consulta}» no debe responderse con una pregunta frecuente ajena.");
        }

        // El dolor siempre va a urgencias, nunca a una pregunta frecuente.
        $this->assertNotContains($this->responder('me duele la muela, cuanto cuesta la consulta'), $respuestasAprobadas);
    }
}
