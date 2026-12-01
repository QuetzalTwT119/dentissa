<?php

namespace App\Support\Dev;

use App\Enums\RolUsuario;
use App\Models\Cita;
use App\Models\Paciente;
use App\Models\Servicio;
use App\Models\Tratamiento;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Datos de prueba "peor caso" para revisar la interfaz (Fase 4 del pulido).
 *
 * Todo se arma EN MEMORIA: ningún modelo se guarda en la base de datos.
 * Los valores son realistas o están justo en el límite que acepta el sistema
 * (nombre y apellido 100, correo 100, tratamiento 150, servicio 100).
 *
 * Conjuntos: demo | peor | vacio | uno | muchos
 */
class CasosExtremos
{
    public const CONJUNTOS = ['demo', 'peor', 'vacio', 'uno', 'muchos'];

    public const NOMBRE_LARGO = 'María Guadalupe de los Ángeles';

    public const APELLIDO_LARGO = 'Wiśniewska-Kowalczyk Fernández de Córdoba y Montenegro';

    public const CORREO_LARGO = 'bartholomew.fitzgerald@clinica-dental-integral-del-pacifico.example.com';

    public const TRATAMIENTO_LARGO = 'Rehabilitación oral completa con coronas de zirconia, incrustaciones estéticas y ajuste oclusal guiado por férula de descarga nocturna';

    public const SERVICIO_LARGO = 'Odontología Estética, Restauradora y Rehabilitación Integral del Adulto Mayor';

    public static function conjunto(?string $valor): string
    {
        return in_array($valor, self::CONJUNTOS, true) ? $valor : 'peor';
    }

    /** Usuario del personal (para la barra del panel y el saludo). */
    public static function usuario(string $conjunto): User
    {
        $usuario = new User;
        $usuario->forceFill([
            'id' => 999_999,
            'nombre' => $conjunto === 'peor' ? self::NOMBRE_LARGO : 'Melissa',
            'apellido' => $conjunto === 'peor' ? self::APELLIDO_LARGO : 'López N.',
            'email' => $conjunto === 'peor' ? self::CORREO_LARGO : 'admin@dentissa.test',
            'rol' => RolUsuario::SuperAdmin,
            'foto_perfil' => null,
        ]);

        return $usuario;
    }

    /** @return array<int, array{nombre:string, apellido:string, telefono:?string, email:?string}> */
    private static function personas(): array
    {
        return [
            ['nombre' => self::NOMBRE_LARGO, 'apellido' => self::APELLIDO_LARGO, 'telefono' => '7551020089', 'email' => self::CORREO_LARGO],
            ['nombre' => 'Jo', 'apellido' => 'Li', 'telefono' => null, 'email' => self::CORREO_LARGO],
            ['nombre' => 'Ñandú', 'apellido' => 'Ötzi Ybáñez', 'telefono' => null, 'email' => null],
            ['nombre' => '😊 Ana', 'apellido' => 'Pérez', 'telefono' => '5512345678', 'email' => 'ana@correo.com'],
            ['nombre' => 'Christopher Alexander', 'apellido' => 'Montgomery-Valenzuela III', 'telefono' => '7551020090', 'email' => 'c.montgomery@example.com'],
        ];
    }

    private static function paciente(int $id, array $datos, int $consultas = 0): Paciente
    {
        $paciente = new Paciente;
        $paciente->forceFill($datos + ['id' => $id, 'tutor_id' => null, 'historial_clinico_count' => $consultas]);
        $paciente->exists = true;
        $paciente->setRelation('tutor', null);

        return $paciente;
    }

    private static function tratamiento(int $id, string $nombre, int $minutos): Tratamiento
    {
        $tratamiento = new Tratamiento;
        $tratamiento->forceFill(['id' => $id, 'nombre' => $nombre, 'duracion_estimada' => $minutos, 'activo' => true]);
        $tratamiento->exists = true;

        return $tratamiento;
    }

    private static function servicio(int $id, string $nombre, Collection $tratamientos): Servicio
    {
        $servicio = new Servicio;
        $servicio->forceFill(['id' => $id, 'nombre' => $nombre, 'activo' => true]);
        $servicio->exists = true;
        $servicio->setRelation('tratamientos', $tratamientos);

        return $servicio;
    }

    /** Servicios y tratamientos para el formulario público de agendar. */
    public static function servicios(string $conjunto): Collection
    {
        if ($conjunto === 'vacio') {
            return collect();
        }

        $demo = collect([
            self::servicio(1, 'Odontología General', collect([
                self::tratamiento(1, 'Limpieza Dental Profunda', 60),
                self::tratamiento(2, 'Extracción Simple', 45),
            ])),
            self::servicio(2, 'Ortodoncia', collect([self::tratamiento(3, 'Valoración de Ortodoncia', 30)])),
        ]);

        if ($conjunto === 'demo') {
            return $demo;
        }

        if ($conjunto === 'uno') {
            return collect([self::servicio(1, 'Odontología General', collect([self::tratamiento(1, 'Limpieza', 1)]))]);
        }

        // Peor caso y "muchos": nombres en el límite, servicio sin tratamientos,
        // duraciones de 1 y de 480 minutos, y muchos tratamientos en un servicio.
        $muchos = collect(range(1, $conjunto === 'muchos' ? 40 : 12))
            ->map(fn (int $i) => self::tratamiento(100 + $i, "Tratamiento de prueba número {$i} con nombre descriptivo", 30 + $i));

        return collect([
            self::servicio(10, self::SERVICIO_LARGO, collect([
                self::tratamiento(10, self::TRATAMIENTO_LARGO, 480),
                self::tratamiento(11, 'Jo', 1),
            ])),
            self::servicio(11, 'Servicio sin tratamientos disponibles', collect()),
            self::servicio(12, 'Odontopediatría', $muchos),
            ...$demo,
        ]);
    }

    /** Página de citas para la agenda. */
    public static function citas(string $conjunto): LengthAwarePaginator
    {
        $porPagina = 20;
        [$total, $cantidad] = match ($conjunto) {
            'vacio' => [0, 0],
            'uno' => [1, 1],
            'muchos' => [1284, $porPagina],
            'demo' => [3, 3],
            default => [27, $porPagina],
        };

        $estados = ['agendada', 'confirmada', 'en_curso', 'completada', 'cancelada', 'no_asistio'];
        $personas = $conjunto === 'demo'
            ? [['nombre' => 'Ana', 'apellido' => 'Pérez', 'telefono' => '5512345678', 'email' => 'ana@correo.com']]
            : self::personas();
        $servicios = $conjunto === 'demo'
            ? [['Odontología General', 'Limpieza Dental Profunda']]
            : [[self::SERVICIO_LARGO, self::TRATAMIENTO_LARGO], ['Ortodoncia', 'Jo'], ['Odontología General', 'Limpieza Dental Profunda']];

        $base = Carbon::now()->startOfDay()->addDays(2)->setTime(9, 0);
        $citas = collect(range(0, max($cantidad - 1, -1)))->filter(fn ($i) => $i >= 0 && $cantidad > 0)->map(function (int $i) use ($estados, $personas, $servicios, $base) {
            [$servicioNombre, $tratamientoNombre] = $servicios[$i % count($servicios)];

            $cita = new Cita;
            $cita->forceFill([
                'id' => 9000 + $i,
                'fecha_hora' => $base->copy()->addMinutes(30 * $i),
                'estado' => $estados[$i % count($estados)],
                'asistencia_confirmada_en' => null,
            ]);
            $cita->exists = true;
            $cita->setRelation('paciente', self::paciente(8000 + $i, $personas[$i % count($personas)]));
            $cita->setRelation('servicio', self::servicio(7000 + $i, $servicioNombre, collect()));
            $cita->setRelation('tratamiento', self::tratamiento(6000 + $i, $tratamientoNombre, 60));

            return $cita;
        })->values();

        return new LengthAwarePaginator($citas, $total, $porPagina, 1, ['path' => request()->url(), 'query' => request()->query()]);
    }

    /** Página de pacientes para el directorio. */
    public static function pacientes(string $conjunto): LengthAwarePaginator
    {
        $porPagina = 20;
        [$total, $cantidad] = match ($conjunto) {
            'vacio' => [0, 0],
            'uno' => [1, 1],
            'muchos' => [1284, $porPagina],
            'demo' => [2, 2],
            default => [5, 5],
        };

        $personas = $conjunto === 'demo'
            ? [['nombre' => 'Ana', 'apellido' => 'Pérez', 'telefono' => '5512345678', 'email' => 'ana@correo.com']]
            : self::personas();
        $consultas = [0, 1, 1284, 12, 3];

        $pacientes = collect(range(0, max($cantidad - 1, 0)))
            ->take($cantidad)
            ->map(fn (int $i) => self::paciente(5000 + $i, $personas[$i % count($personas)], $consultas[$i % count($consultas)]));

        return new LengthAwarePaginator($pacientes, $total, $porPagina, 1, ['path' => request()->url(), 'query' => request()->query()]);
    }

    /**
     * Datos de la portada pública (01/12/2026, rediseño "Retrato"). Mismas variables
     * que pasa la ruta "/" a welcome.blade.php. Límites reales: dirección 200,
     * misión y visión 400, servicio 100, tratamiento 150 (15 a 480 min), oferta
     * 120 + 300, testimonio 600, pregunta 200, título de galería 100, caso 150.
     * Sin límite: respuesta de pregunta y descripción de galería, caso y servicio.
     *
     * @return array<string, mixed>
     */
    public static function portada(string $conjunto): array
    {
        $contacto = config('dentissa.contacto');
        $vacio = $conjunto === 'vacio';
        $uno = $conjunto === 'uno';
        $peor = in_array($conjunto, ['peor', 'muchos'], true);

        if ($peor) {
            $contacto['direccion'] = 'Av. Revolución Mexicana esquina con Prolongación Ignacio Zaragoza 1284, Local 3, Planta Alta, Fraccionamiento Jardines del Valle Sección Segunda, 78421 Villa de Pozos, S.L.P.';
            $contacto['mision'] = str_repeat('Brindar atención odontológica integral, ética y cercana a cada familia de la región, explicando cada diagnóstico con calma. ', 3);
            $contacto['vision'] = str_repeat('Ser el consultorio de confianza de Villa de Pozos por su trato humano, su puntualidad y resultados duraderos. ', 3);
        }
        if ($vacio) {
            $contacto['direccion'] = '';
            $contacto['mision'] = '';
            $contacto['vision'] = '';
        }

        $foto = fn (string $nombre) => '../images/dentissa/'.$nombre.'.jpg';
        $imagen = function (int $id, ?string $url, ?string $titulo, ?string $descripcion = null, int $orden = 0) {
            $img = new \App\Models\Imagen;
            $img->forceFill(['id' => $id, 'url' => $url, 'titulo' => $titulo, 'descripcion' => $descripcion, 'orden' => $orden, 'activa' => true]);
            $img->exists = true;

            return $img;
        };

        // Especialidades: nombre en el límite (100), una sin tratamientos (por teléfono),
        // una con un solo tratamiento (singular) y descripciones largas.
        $servicioCon = function (int $id, string $nombre, ?string $descripcion, int $tratamientos) {
            $servicio = self::servicio($id, $nombre, collect(range(1, $tratamientos))->filter(fn () => $tratamientos > 0)
                ->map(fn ($i) => self::tratamiento($id * 10 + $i, "Tratamiento {$i}", 30)));
            $servicio->forceFill(['descripcion' => $descripcion, 'imagen' => null]);

            return $servicio;
        };
        $serviciosPeor = collect([
            $servicioCon(1, self::SERVICIO_LARGO.' y Prótesis', str_repeat('Coronas, puentes, carillas y prótesis removibles para devolver función y estética. ', 4), 12),
            $servicioCon(2, 'Ortodoncia', null, 0),
            $servicioCon(3, 'Endodoncia', 'Tratamiento de conductos.', 1),
            $servicioCon(4, 'Periodoncia e Implantología Avanzada con Regeneración Ósea Guiada', 'Encías y hueso.', 3),
        ]);
        $servicios = match ($conjunto) {
            'vacio' => collect(),
            'uno' => collect([$servicioCon(1, 'Odontología General', 'Limpieza, resinas y extracciones.', 1)]),
            'muchos' => collect(range(1, 30))->map(fn ($i) => $servicioCon($i, $i % 3 === 0 ? self::SERVICIO_LARGO : "Especialidad {$i}", 'Descripción breve.', $i % 4)),
            'demo' => collect([$servicioCon(1, 'Odontología General', 'Valoración, limpieza y resinas.', 4), $servicioCon(2, 'Odontología Estética', 'Blanqueamiento dental.', 1)]),
            default => $serviciosPeor,
        };

        // Ofertas: título 120 y descripción 300 (límites), precio con centavos, 1 lugar.
        $oferta = function (int $id, string $titulo, string $descripcion, array $extra = []) {
            $o = new \App\Models\Oferta;
            $o->forceFill($extra + [
                'id' => $id, 'titulo' => $titulo, 'descripcion' => $descripcion, 'tipo' => 'descuento',
                'tipo_valor' => 'porcentaje', 'valor_descuento' => 15, 'precio_especial' => null,
                'fecha_inicio' => now()->subDay(), 'fecha_fin' => now()->addDays(20), 'cupo_total' => 0,
                'lugares_usados' => 0, 'id_tratamiento' => 1, 'imagen' => null,
            ]);
            $o->exists = true;
            $o->setRelation('tratamiento', self::tratamiento(1, self::TRATAMIENTO_LARGO, 60));

            return $o;
        };
        $tituloOferta = 'Paquete de limpieza profunda con ultrasonido, pulido, aplicación de flúor y revisión completa para toda la familia';
        $descripcionOferta = 'Válido de lunes a viernes para pacientes nuevos y de siempre, con cita previa. Incluye valoración, limpieza con ultrasonido, pulido y aplicación de flúor. No acumulable con otras promociones ni con planes de tratamiento en curso. El pago se realiza en el consultorio el día de tu cita.';
        $ofertas = match ($conjunto) {
            'vacio' => collect(),
            'uno' => collect([$oferta(1, 'Limpieza de fin de año', 'Descuento en tu limpieza dental durante diciembre.', ['cupo_total' => 1])]),
            'demo' => collect([$oferta(1, 'Limpieza de fin de año', 'Descuento en tu limpieza dental durante diciembre.', ['cupo_total' => 20])]),
            default => collect([
                $oferta(1, mb_substr($tituloOferta, 0, 120), mb_substr($descripcionOferta, 0, 300), ['precio_especial' => 12500.5, 'cupo_total' => 10, 'lugares_usados' => 9]),
                $oferta(2, 'Gratis', 'Revisión sin costo para niños menores de 12 años.', ['tipo' => 'bonificacion', 'valor_descuento' => 0]),
                $oferta(3, 'Blanqueamiento', 'Descuento en blanqueamiento en consultorio.'),
            ]),
        };

        // Testimonios: 600 caracteres, nombre largo y con emoji, una estrella.
        $testimonio = function (int $id, array $persona, string $comentario, int $estrellas) {
            $t = new \App\Models\Testimonio;
            $t->forceFill(['id' => $id, 'comentario' => $comentario, 'calificacion' => $estrellas, 'estado' => 'aprobado']);
            $t->exists = true;
            $t->setRelation('paciente', self::paciente(4000 + $id, $persona));

            return $t;
        };
        $comentarioLargo = mb_substr(str_repeat('Llevé a mi mamá de 82 años y la doctora le explicó todo con paciencia, le mostró su radiografía y nos dio el presupuesto por escrito antes de empezar. ', 5), 0, 600);
        $personas = self::personas();
        $testimonios = match ($conjunto) {
            'vacio' => collect(),
            'uno' => collect([$testimonio(1, $personas[3], 'Muy buena atención, puntual.', 5)]),
            'demo' => collect([$testimonio(1, $personas[3], 'Muy buena atención, puntual y amable.', 5), $testimonio(2, ['nombre' => 'Luis', 'apellido' => 'Gómez'], 'Me explicaron todo con calma.', 4)]),
            default => collect([
                $testimonio(1, $personas[0], $comentarioLargo, 5),
                $testimonio(2, $personas[1], 'Bien.', 1),
                $testimonio(3, $personas[3], '👍👍👍 Excelente', 5),
                $testimonio(4, $personas[4], 'Puntuales y muy limpios.', 4),
            ]),
        };
        $calificacion = (object) match ($conjunto) {
            'vacio' => ['promedio' => null, 'total' => 0],
            'uno' => ['promedio' => 5, 'total' => 1],
            'demo' => ['promedio' => 4.5, 'total' => 2],
            default => ['promedio' => 4.2857, 'total' => 1284],
        };

        // Galería: título 100, descripción sin límite, una foto borrada del disco.
        $galeria = match ($conjunto) {
            'vacio' => collect(),
            'uno' => collect([$imagen(1, $foto('odontologia-general'), 'Sillón dental')]),
            'demo' => collect([$imagen(1, $foto('odontologia-general'), 'Sillón dental', 'Junto a la ventana.'), $imagen(2, $foto('odontologia-estetica'), 'Recepción')]),
            default => collect([
                $imagen(1, $foto('odontologia-general'), mb_substr('Sala de atención principal con sillón eléctrico, lámpara LED de luz fría y vista al jardín interior del consultorio', 0, 100), str_repeat('Instrumental esterilizado y empaquetado para cada paciente. ', 6)),
                $imagen(2, 'galeria/foto-borrada-del-disco.jpg', 'Recepción'),
                $imagen(3, $foto('ortodoncia'), null),
            ]),
        };

        // Casos: título 150, uno con una sola foto.
        $caso = function (int $id, string $titulo, ?string $descripcion, array $urls) use ($imagen) {
            $c = new \App\Models\Caso;
            $c->forceFill(['id' => $id, 'titulo' => $titulo, 'descripcion' => $descripcion, 'activo' => true]);
            $c->exists = true;
            $c->setRelation('imagenes', collect($urls)->values()->map(fn ($url, $i) => $imagen(900 + $id * 10 + $i, $url, null, null, $i)));

            return $c;
        };
        $casos = match ($conjunto) {
            'vacio' => collect(),
            'uno', 'demo' => collect([$caso(1, 'Blanqueamiento', 'Una sesión.', [$foto('odontologia-estetica'), $foto('odontologia-general')])]),
            default => collect([
                $caso(1, mb_substr('Rehabilitación oral completa con coronas de zirconia en el sector anterior superior e inferior y ajuste oclusal con férula de descarga nocturna', 0, 150), str_repeat('Paciente de 54 años con desgaste severo por bruxismo. ', 5), [$foto('odontologia-estetica'), $foto('odontologia-general')]),
                $caso(2, 'Jo', null, [$foto('ortodoncia')]),
                $caso(3, 'Retiro de caries', 'Resina del color del diente.', [$foto('endodoncia'), $foto('periodoncia')]),
            ]),
        };

        // Preguntas: 200 (límite) y respuesta sin límite.
        $faq = function (int $id, string $pregunta, string $respuesta) {
            $f = new \App\Models\PreguntaFrecuente;
            $f->forceFill(['id' => $id, 'pregunta' => $pregunta, 'respuesta' => $respuesta, 'activa' => true, 'orden' => $id]);
            $f->exists = true;

            return $f;
        };
        $preguntaLarga = mb_substr('¿Si ya tengo un tratamiento de ortodoncia empezado con otro dentista puedo continuarlo aquí, cuánto cuesta el cambio y qué documentos o radiografías tengo que traer a la primera cita?', 0, 200);
        $faqs = match ($conjunto) {
            'vacio' => collect(),
            'uno' => collect([$faq(1, '¿Atienden niños?', 'Sí.')]),
            'demo' => collect([$faq(1, '¿Necesito cuenta para agendar?', 'No, solo tu nombre y teléfono.'), $faq(2, '¿Qué formas de pago aceptan?', 'Efectivo y tarjeta.')]),
            'muchos' => collect(range(1, 40))->map(fn ($i) => $faq($i, "¿Pregunta frecuente número {$i}?", 'Respuesta breve.')),
            default => collect([
                $faq(1, $preguntaLarga, str_repeat('Sí. Trae tus radiografías y el expediente de tu dentista anterior; en la valoración la doctora revisa el avance y te da un presupuesto por escrito para continuar. ', 6)),
                $faq(2, '¿?', 'Sí.'),
                $faq(3, '¿Aceptan pagos con tarjeta, transferencia o meses sin intereses?', 'Efectivo, tarjeta y transferencia.'),
            ]),
        };

        $horario = match ($conjunto) {
            'vacio' => [],
            'uno' => ['Lunes de 9:00 a 14:00 hrs'],
            'demo' => ['Lunes a viernes de 9:00 a 18:00 hrs'],
            default => ['Lunes de 8:00 a 14:00 hrs', 'Martes de 9:00 a 19:00 hrs', 'Miércoles de 10:00 a 20:00 hrs', 'Jueves de 8:00 a 14:00 hrs', 'Viernes de 9:00 a 21:00 hrs', 'Sábado de 9:00 a 13:00 hrs', 'Domingo de 10:00 a 12:00 hrs'],
        };

        $valoracion = $vacio ? null : self::tratamiento(1, 'Valoración', $uno ? 15 : ($peor ? 480 : 30));

        return [
            'canLogin' => true,
            'estadoConsultorio' => $vacio ? null : ['abierto' => false, 'texto' => $peor ? 'Cerrado ahora · abre el miércoles a las 10:00' : 'Abierto hoy hasta las 18:00'],
            'horarioSemanal' => $horario,
            'horarioHoy' => $vacio ? null : (object) ['hora_apertura' => 9, 'hora_cierre' => $peor ? 21 : 18],
            'servicios' => $servicios,
            'ofertas' => $ofertas,
            'totalOfertas' => $conjunto === 'muchos' ? 14 : $ofertas->count(),
            'testimonios' => $testimonios,
            'calificacion' => $calificacion,
            'ofertaBarra' => $ofertas->first(),
            'galeria' => $galeria,
            'casos' => $casos,
            'faqs' => $faqs,
            'contacto' => $contacto,
            'fotoInicio' => null,
            'pacientesALaVez' => 1,
            'valoracion' => $valoracion,
        ];
    }

    /** Resumen que muestra la pantalla de confirmación al agendar. */
    public static function resumenConfirmacion(string $conjunto): array
    {
        return [
            'tratamiento' => $conjunto === 'peor' ? self::TRATAMIENTO_LARGO : 'Limpieza Dental Profunda',
            'fecha' => 'miércoles 26 de noviembre de 2026',
            'hora' => '10:00',
        ];
    }
}
