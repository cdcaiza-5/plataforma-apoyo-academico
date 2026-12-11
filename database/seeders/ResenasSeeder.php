<?php

namespace Database\Seeders;

use App\Models\Materia;
use App\Models\Profesor;
use App\Models\Resena;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ResenasSeeder extends Seeder
{
    public function run(): void
    {
        $materias = Materia::activos()->with('profesores:id')->get()->keyBy('codigo');
        $profesores = Profesor::activos()->get()->keyBy('nombre');
        $autores = User::where('rol', 'estudiante')->whereLike('email', '%@apoyo.test')->get()->keyBy('email');

        DB::transaction(function () use ($materias, $profesores, $autores) {
            $afectadas = [];
            $docentes = [];
            foreach (self::EJEMPLOS as $clave => [$correo, $codigo, $nombre, $calificacion, $texto, $comentario]) {
                $autor = $autores->get($correo.'@apoyo.test');
                $materia = $codigo !== null ? $materias->get($codigo) : null;
                $profesor = $nombre !== null ? $profesores->get($nombre) : null;

                if (! $autor || ($codigo !== null && ! $materia) || ($nombre !== null && ! $profesor)
                    || ($materia && $profesor && ! $materia->profesores->contains($profesor))) {
                    continue;
                }

                $fecha = now()->subDays(3 + count($afectadas) + count($docentes));
                $resena = Resena::unguarded(fn () => Resena::withTrashed()->firstOrCreate(['clave_demo' => $clave], [
                    'user_id' => $autor->id,
                    'materia_id' => $materia?->id,
                    'profesor_id' => $profesor?->id,
                    'texto' => $texto,
                    'calificacion' => $calificacion,
                    'anonima' => in_array($clave, ['datos-araujo', 'poo-materia'], true),
                    'created_at' => $fecha,
                    'updated_at' => $fecha,
                ]));

                if (! $resena->wasRecentlyCreated) {
                    continue;
                }

                if ($materia) {
                    $afectadas[] = $materia->id;
                }
                if ($profesor) {
                    $docentes[] = $profesor->id;
                }

                $companero = $autores->first(fn (User $usuario) => ! $usuario->is($autor));
                if ($comentario !== null && $companero) {
                    $resena->comentarios()->make(['texto' => $comentario])->autor()->associate($companero)->save();
                }
                if ($clave === 'bdd-materia') {
                    $resena->archivos()->save(ArchivosDeEjemplo::pdf('consejos-examen-bdd.pdf', 'Repaso de bases de datos', [
                        'Practica consultas con JOIN, GROUP BY y subconsultas.',
                        'Repasa las formas normales con ejemplos propios.',
                        'Comprueba qué pasa si una transacción falla a mitad de una operación.',
                    ]));
                }
            }

            Materia::whereKey(array_unique($afectadas))->orderBy('id')->lockForUpdate()->get()->each->recalcularPromedio();
            Profesor::whereKey(array_unique($docentes))->orderBy('id')->lockForUpdate()->get()->each->recalcularPromedio();
        });
    }

    private const EJEMPLOS = [
        'web-campana' => ['estudiante', 'COMPA0G07', 'Ing. Mauricio Campaña', 5,
            'al principio me perdia con las rutas. cuando hicimos el formulario y lo conectamos con la base ya me quedo claro :)',
            'A mí también me ayudó ver el proyecto desde cero.'],
        'web-avanzado-campana' => ['mateo.r', 'COMPA0G09', 'Ing. Mauricio Campaña', 4,
            'Probar la API aparte nos ahorró un montón de tiempo. Igual nos confiamos con el último sprint y terminamos juntando todo a última hora 😅',
            null],
        'pruebas-campana' => ['valeria_g', 'COMPA0G15', 'Ing. Mauricio Campaña', 5,
            'yo solo probaba con datos que sabia que iban a funcionar. en el taller metimos un correo raro y ahi salio el error que no habia visto',
            'Las pruebas con datos inválidos fueron las que más me sirvieron.'],
        'arquitectura-campana' => ['camila.v', 'COMPA0G21', 'Ing. Mauricio Campaña', 4,
            'Comparar dos diseños para el mismo problema me ayudó a justificar las decisiones del proyecto. Habría practicado un caso más.',
            null],
        'datos-araujo' => ['dani.p', 'COMPA0J09', 'Ing. Orlen Araujo', 4,
            'si se les enreda el recorrido de un arbol, dibujenlo primero. hice eso en el taller y recien ahi vi por donde tenia que volver',
            'sí, los dibujos ayudaban full'],
        'datos-villacis' => ['joel.m', 'COMPA0J09', 'Ing. David Villacís', 3,
            'Con listas y colas me fue bien. Los árboles sí me costaron más y llegué al parcial con dudas sobre cuándo toca rotar.',
            null],
        'poo-lascano' => ['sebas.c', 'COMPA0J08', 'Ing. Edison Lascano', 5,
            'Lo de las interfaces no me hacía clic hasta que cambiamos una clase sin tocar el resto. Ese ejemplo sí me quedó 🙂',
            null],
        'poo-gualotuna' => ['sofi.e', 'COMPA0J08', 'Ing. Tatiana Gualotuña', 4,
            'en la revision del taller vi que tenia el mismo codigo en tres clases. lo cambie para la siguiente entrega y quedo mucho mas facil de leer',
            null],
        'calculo-mera' => ['ana.lu', 'EXCTA0301', 'Ing. Jacobo Mera', 4,
            'En los ejercicios de derivadas me ayudó que explicara cuándo conviene usar cada regla.',
            null],
        'algebra-castillo' => ['nico.b', 'EXCTA0302', 'Ing. Sergio Castillo', 4,
            'Entendí mejor los cambios de base al hacer el ejemplo primero con un dibujo y luego con matrices.',
            null],
        'campana-profesor' => ['estudiante', null, 'Ing. Mauricio Campaña', 4,
            'Me gusta que en las revisiones señale qué parte del trabajo conviene ajustar primero. Eso ahorra tiempo en las entregas.',
            null],
        'tapia-profesor' => ['camila.v', null, 'Freddy Mauricio Tapia León', 4,
            'me gusto que nos pidiera explicar nuestras decisiones. al inicio daba nervios, pero me ayudo a ordenar las ideas',
            null],
        'araujo-profesor' => ['valeria_g', null, 'Ing. Orlen Araujo', 4,
            'Me sirve que cuando alguien pregunta, retomemos el ejemplo donde se perdió en vez de volver a explicar todo desde cero.',
            null],
        'gualotuna-profesor' => ['mateo.r', null, 'Ing. Tatiana Gualotuña', 5,
            'Las correcciones me dieron una idea clara de qué mejorar para la siguiente entrega. Gracias por el dato de la bibliografía :)',
            null],
        'poo-materia' => ['sebas.c', 'COMPA0J08', null, 4,
            'Para el proyecto nos sirvió probar primero una versión pequeña y separar después las responsabilidades de las clases.',
            null],
        'distribuidas-materia' => ['estudiante', 'COMPA0G16', null, 5,
            'hasta que abri dos pestañas y vi llegar el mismo mensaje no entendia bien lo de websockets. prueben tambien apagar reverb, esa parte nos dio conversa para la expo 👍',
            'Nos pasó eso en el laboratorio y fue la parte que más nos enseñó.'],
        'web-materia' => ['majo.s', 'COMPA0G07', null, 4,
            'La primera vez que conecté mi formulario con la base sentí que todo lo anterior por fin cuadraba.',
            null],
        'bdd-materia' => ['andres.f', 'COMPA0H02', null, 4,
            'los joins me quedaron mas claros cuando los hice con datos pequenos. vale la pena practicar antes del parcial',
            null],
        'datos-materia' => ['kevin_t', 'COMPA0J09', null, 3,
            'La de grafos se me hizo pesada al inicio. Ya cuando dibujé el recorrido en papel pude ver por qué estaba visitando dos veces el mismo nodo.',
            null],
        'calidad-materia' => ['valeria_g', 'COMPA0G18', null, 2,
            'Me habría gustado dedicar más tiempo a revisar un proyecto completo. Con ejemplos más pequeños me costó juntar los temas.',
            null],
    ];
}
