<?php

namespace Database\Seeders;

use App\Enums\TipoReaccion;
use App\Models\Comentario;
use App\Models\Materia;
use App\Models\Profesor;
use App\Models\Reaccion;
use App\Models\Resena;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Random\Engine\Mt19937;
use Random\Randomizer;

class ResenasSeeder extends Seeder
{
    /** Semilla fija: los datos de ejemplo son siempre los mismos. */
    private Randomizer $azar;

    /** @var array<string, list<string>> Textos aún no usados por grupo. */
    private array $pendientes = [];

    public function run(): void
    {
        $this->azar = new Randomizer(new Mt19937(36882));

        $estudiantes = User::where('rol', 'estudiante')->orderBy('id')->get();
        $demo = $estudiantes->firstWhere('name', 'estudiante');

        $calificacionesProfesores = [
            'Ing. Andrea Villacís' => [5, 5, 4, 5, 4, 5],
            'Dr. Mauricio Salazar' => [3, 2, 4, 3, 2],
            'Ing. Paola Benítez' => [5, 4, 5, 4],
            'Mgtr. Diego Paredes' => [4, 3, 4],
            'Dra. Lucía Ortega' => [5, 4],
            'Ing. Fernando Cárdenas' => [2, 3, 1, 3],
            'Ing. Gabriela Montalvo' => [5, 5, 4],
            'Dr. Ramiro Espinosa' => [3, 4],
            'Ing. Héctor Mora' => [3, 4],
        ];
        $calificacionesMaterias = [
            'Aplicaciones Distribuidas' => [5, 4, 4, 5],
            'Base de Datos' => [4, 5, 3],
            'Programación Orientada a Objetos' => [4, 4],
            'Estructuras de Datos' => [3, 2, 4],
            'Ingeniería de Requisitos' => [4],
            'Redes de Computadoras' => [2, 3],
            'Cálculo Diferencial e Integral' => [2, 3, 2],
            'Álgebra Lineal' => [3],
            'Física I' => [3],
        ];
        // El estudiante de demostración escribe la primera reseña de estas fichas.
        $delDemo = ['Ing. Andrea Villacís', 'Dr. Mauricio Salazar', 'Aplicaciones Distribuidas'];

        foreach ([[Profesor::class, $calificacionesProfesores, 'profesor'], [Materia::class, $calificacionesMaterias, 'materia']] as [$modelo, $plan, $tipo]) {
            foreach ($plan as $nombre => $calificaciones) {
                $objetivo = $modelo::where('nombre', $nombre)->firstOrFail();
                $autores = $this->mezclar($estudiantes->reject(fn ($u) => $u->is($demo)));
                if (in_array($nombre, $delDemo, true)) {
                    $autores->prepend($demo);
                }

                foreach ($calificaciones as $i => $calificacion) {
                    $creada = now()->subDays($this->azar->getInt(3, 230))->subMinutes($this->azar->getInt(0, 1440));
                    $resena = Resena::create([
                        'user_id' => $autores[$i]->id,
                        'profesor_id' => $tipo === 'profesor' ? $objetivo->id : null,
                        'materia_id' => $tipo === 'materia' ? $objetivo->id : null,
                        'texto' => $this->texto($tipo, $calificacion),
                        'calificacion' => $calificacion,
                        'anonima' => $this->azar->getInt(1, 100) <= 25,
                        'created_at' => $creada,
                        'updated_at' => $this->azar->getInt(1, 100) <= 15 ? $creada->copy()->addDays(2) : $creada,
                    ]);

                    $this->interacciones($resena, $estudiantes);
                }
            }
        }

        $this->adjuntos();
    }

    private function interacciones(Resena $resena, Collection $estudiantes): void
    {
        $otros = $this->mezclar($estudiantes->reject(fn ($u) => $u->id === $resena->user_id));

        // Reacciones: como máximo una por estudiante (índice único resena_id + user_id).
        $tipos = $resena->calificacion <= 2
            ? ['util', 'util', 'desacuerdo', 'desacuerdo', 'sorpresa', 'divertido']
            : ['util', 'util', 'util', 'me_encanta', 'me_encanta', 'divertido', 'sorpresa', 'desacuerdo'];
        foreach ($otros->take($this->azar->getInt(0, 8)) as $usuario) {
            Reaccion::create([
                'resena_id' => $resena->id,
                'user_id' => $usuario->id,
                'tipo' => TipoReaccion::from($tipos[$this->azar->getInt(0, count($tipos) - 1)]),
                'created_at' => $resena->created_at->copy()->addHours($this->azar->getInt(1, 72)),
            ]);
        }

        if ($this->azar->getInt(1, 100) <= 55) {
            $momento = $resena->created_at->copy();
            foreach ($otros->reverse()->take($this->azar->getInt(1, 3)) as $usuario) {
                $momento = $momento->copy()->addHours($this->azar->getInt(2, 60));
                Comentario::create([
                    'resena_id' => $resena->id,
                    'user_id' => $usuario->id,
                    'texto' => $this->tomar('comentario', self::COMENTARIOS),
                    'created_at' => $momento,
                    'updated_at' => $momento,
                ]);
            }
        }
    }

    private function adjuntos(): void
    {
        $distribuidas = Resena::whereRelation('materia', 'nombre', 'Aplicaciones Distribuidas')->oldest()->first();
        $distribuidas?->archivos()->save(ArchivosDeEjemplo::png('arquitectura-nodos.png', 640, 360, [
            [0, 0, 640, 48, [26, 115, 84]],
            [40, 110, 150, 80, [209, 250, 229]], [245, 110, 150, 80, [224, 242, 254]], [450, 110, 150, 80, [237, 233, 254]],
            [40, 250, 150, 70, [254, 243, 199]], [245, 250, 150, 70, [254, 226, 226]],
            [190, 146, 55, 8, [120, 113, 108]], [395, 146, 55, 8, [120, 113, 108]], [111, 190, 8, 60, [120, 113, 108]],
        ]));

        $bases = Resena::whereRelation('materia', 'nombre', 'Base de Datos')->oldest()->first();
        $bases?->archivos()->save(ArchivosDeEjemplo::pdf('consejos-examen-bdd.pdf', 'Consejos para el examen de Base de Datos', [
            '1. Practica consultas con JOIN, GROUP BY y subconsultas.',
            '2. Repasa las formas normales hasta la 3FN con ejemplos propios.',
            '3. Entiende ACID: atomicidad, consistencia, aislamiento y durabilidad.',
            '4. Diferencia los niveles de aislamiento y los bloqueos FOR UPDATE.',
            '5. Lleva hecho el diagrama entidad-relación del proyecto.',
        ]));

        $salazar = Resena::whereRelation('profesor', 'nombre', 'Dr. Mauricio Salazar')->oldest()->first();
        $salazar?->archivos()->save(ArchivosDeEjemplo::pdf('temas-primer-parcial.pdf', 'Temas evaluados en el primer parcial', [
            'Límites laterales y al infinito.',
            'Continuidad de funciones a trozos.',
            'Derivadas por definición y regla de la cadena.',
            'Problemas de razón de cambio.',
        ]));
    }

    private function texto(string $tipo, int $calificacion): string
    {
        $grupo = $calificacion >= 4 ? 'alta' : ($calificacion === 3 ? 'media' : 'baja');
        $pares = $tipo === 'profesor' ? self::PROFESORES[$grupo] : self::MATERIAS[$grupo];

        return $this->tomar("{$tipo}-{$grupo}-1", array_column($pares, 0))
            .' '.$this->tomar("{$tipo}-{$grupo}-2", array_column($pares, 1));
    }

    /**
     * Toma textos sin repetir hasta agotar el grupo; luego vuelve a mezclarlo.
     *
     * @param  list<string>  $textos
     */
    private function tomar(string $clave, array $textos): string
    {
        if (empty($this->pendientes[$clave])) {
            $this->pendientes[$clave] = $this->azar->shuffleArray($textos);
        }

        return array_shift($this->pendientes[$clave]);
    }

    private function mezclar(Collection $coleccion): Collection
    {
        return collect($this->azar->shuffleArray($coleccion->values()->all()));
    }

    /*
     * Cada texto se arma con una primera y una segunda oración elegidas por
     * separado, para que las reseñas de ejemplo no se repitan. Redacción
     * neutra en género porque se combinan con cualquier docente.
     */
    private const PROFESORES = [
        'alta' => [
            ['Explica con mucha paciencia y siempre se queda después de clase para resolver dudas.', 'Las evaluaciones son exigentes, pero coinciden con lo que se ve en clase.'],
            ['De los mejores docentes que he tenido en la carrera.', 'Trae ejemplos reales de la industria y deja que propongamos nuestros propios proyectos.'],
            ['Tiene una organización excelente: el sílabo se cumple al pie de la letra.', 'Recomiendo leer el material antes de cada clase para aprovecharla mejor.'],
            ['Las clases son dinámicas y participativas.', 'Al principio parece exigente con las entregas, pero es porque quiere que aprendamos a trabajar en serio.'],
            ['Responde los correos rápido y da retroalimentación detallada de cada trabajo.', 'Se nota que le importa que el curso aprenda.'],
            ['Domina el tema y lo explica de forma sencilla.', 'Las tutorías me salvaron el semestre.'],
            ['Califica de forma justa y explica en qué fallaste.', 'Los talleres en clase ayudan mucho para el examen.'],
            ['Se esfuerza por que nadie se quede atrás.', 'Las notas se publican a tiempo y siempre hay recalificación si algo está mal.'],
        ],
        'media' => [
            ['Sabe mucho del tema, pero a veces avanza demasiado rápido.', 'Conviene llevar la materia al día para no perderse.'],
            ['Las clases son buenas.', 'Eso sí, las evaluaciones tienen preguntas de temas que casi no se vieron.'],
            ['Es accesible y amable, pero las explicaciones son algo desordenadas.', 'Ayuda mucho estudiar con los libros recomendados.'],
            ['Cumple con lo necesario.', 'Los deberes son muchos para el peso que tienen en la nota final.'],
            ['Depende del paralelo: en el mío las clases fueron entretenidas.', 'Lo malo es que tardó bastante en subir las calificaciones.'],
        ],
        'baja' => [
            ['Llega tarde con frecuencia y las clases se limitan a leer diapositivas.', 'Casi todo lo tuve que aprender por mi cuenta.'],
            ['Los criterios de evaluación no están claros y cambian a mitad del semestre.', 'Es difícil saber qué se espera de los trabajos.'],
            ['No responde dudas fuera de clase y las notas se publican muy tarde.', 'Recomiendo formar grupos de estudio desde el inicio.'],
            ['Las prácticas de laboratorio no funcionaban y nunca se repusieron.', 'Faltó organización en todo el curso.'],
            ['Las clases se dedican a resolver ejercicios sin explicar la teoría detrás.', 'Para el examen eso no alcanza.'],
        ],
    ];

    private const MATERIAS = [
        'alta' => [
            ['Materia muy útil para la carrera.', 'Se aplica directamente en los proyectos integradores y en las prácticas preprofesionales.'],
            ['El proyecto final es pesado, pero es donde más se aprende.', 'Empiecen temprano y repartan bien el trabajo en el grupo.'],
            ['Contenido muy bien estructurado.', 'Las bases que deja sirven para varias materias de semestres superiores.'],
            ['Al inicio asusta, pero con práctica constante se vuelve de las más interesantes de la malla.', 'Recomiendo hacer todos los ejercicios de los talleres: el examen sigue la misma lógica.'],
            ['Se nota que el contenido está actualizado.', 'Lo que se aprende aquí lo piden en casi todas las ofertas de prácticas.'],
        ],
        'media' => [
            ['La teoría es interesante, pero la carga de trabajo es alta para los créditos que tiene.', 'Lo más complicado es el segundo parcial, que acumula todos los temas.'],
            ['Es una materia de mucha práctica.', 'Si te atrasas en las primeras semanas, cuesta bastante ponerse al día.'],
            ['Buen contenido, aunque algunos temas se sienten desactualizados.', 'Conviene complementar con tutoriales en línea.'],
            ['Útil, pero con mucha teoría al inicio.', 'La parte práctica llega recién al final del semestre.'],
        ],
        'baja' => [
            ['Muy teórica y con poca relación con lo que se hace en la práctica.', 'El examen final pesa demasiado en la nota.'],
            ['Demasiado contenido para un semestre.', 'Se ven los temas por encima y no da tiempo de practicarlos.'],
            ['Los laboratorios no tienen el equipo necesario.', 'Además, las guías no están actualizadas.'],
            ['Los parciales tienen muy poco tiempo para la cantidad de ejercicios.', 'Más que entender, hay que ir rápido.'],
            ['Casi no hay material de apoyo oficial.', 'Todo depende de los apuntes que se compartan entre compañeros.'],
        ],
    ];

    private const COMENTARIOS = [
        'Totalmente de acuerdo, a mí me pasó lo mismo el semestre pasado.',
        '¡Gracias por el dato! Justo voy a tomarla el próximo semestre.',
        'En mi paralelo fue diferente, pero entiendo lo que dices.',
        '¿Sabes si sigue dando tutorías los martes?',
        'Confirmo lo del proyecto final: empiecen desde la primera semana.',
        'Muy útil la reseña, ya sé qué esperar.',
        'Yo la tomé en modalidad intensiva y fue más llevadera.',
        'Lo de las diapositivas es real, pero el libro ayuda bastante.',
        'Recomiendo el canal de ejercicios resueltos que compartieron en el grupo del curso.',
        '¿Cuánto pesaba el examen final sobre la nota?',
        'Yo no lo vi tan difícil, pero sí hay que estudiar constante.',
        'Exacto, los talleres son clave para aprobar.',
        'Gracias, me ayudó a decidir el paralelo.',
        'Ojalá actualicen las guías del laboratorio pronto.',
        'Con grupo de estudio se hace mucho más fácil, se los aseguro.',
    ];
}
