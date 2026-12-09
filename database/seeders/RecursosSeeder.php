<?php

namespace Database\Seeders;

use App\Models\Materia;
use App\Models\Recurso;
use App\Models\User;
use Illuminate\Database\Seeder;

class RecursosSeeder extends Seeder
{
    public function run(): void
    {
        $usuario = fn (string $nombre) => User::where('name', $nombre)->value('id');
        $materia = fn (string $nombre) => Materia::where('nombre', $nombre)->value('id');

        $recursos = [
            ['Aplicaciones Distribuidas', 'estudiante', 'Resumen: transacciones ACID y bloqueos', 'Resumen de clase con ejemplos de DB::transaction, lockForUpdate y el orden de bloqueo para evitar interbloqueos.', 40, [
                ['pdf', 'resumen-acid.pdf', 'Transacciones ACID y bloqueos', [
                    'Atomicidad: todo o nada; si algo falla se hace rollback.',
                    'Consistencia: las restricciones (CHECK, UNIQUE, FK) siempre se cumplen.',
                    'Aislamiento: SELECT ... FOR UPDATE serializa a quienes modifican la misma fila.',
                    'Durabilidad: tras el COMMIT el cambio sobrevive a una caída del nodo.',
                    'Regla práctica: bloquear siempre en el mismo orden para evitar deadlocks.',
                ]],
            ]],
            ['Aplicaciones Distribuidas', 'mateo.r', 'Guía rápida de WebSockets con Reverb', 'Pasos para levantar Reverb en Docker y escuchar eventos con Laravel Echo.', 25, [
                ['pdf', 'guia-reverb.pdf', 'WebSockets con Laravel Reverb', [
                    '1. Configurar BROADCAST_CONNECTION=reverb en el archivo .env.',
                    '2. Levantar el nodo: php artisan reverb:start --host=0.0.0.0.',
                    '3. Crear el evento con ShouldBroadcastNow y un canal público.',
                    '4. En el navegador: Echo.channel(nombre).listen(".Evento", fn).',
                    '5. Si el nodo de WebSockets cae, la petición HTTP debe seguir funcionando.',
                ]],
                ['png', 'diagrama-eventos.png', 640, 300, [
                    [0, 0, 640, 40, [26, 115, 84]],
                    [40, 110, 160, 90, [209, 250, 229]], [240, 110, 160, 90, [224, 242, 254]], [440, 110, 160, 90, [254, 243, 199]],
                    [200, 150, 40, 8, [120, 113, 108]], [400, 150, 40, 8, [120, 113, 108]],
                ]],
            ]],
            ['Base de Datos', 'valeria_g', 'Ejercicios de normalización resueltos', 'Diez ejercicios de 1FN a 3FN con la solución paso a paso.', 70, [
                ['pdf', 'normalizacion-resuelta.pdf', 'Normalización: ejercicios resueltos', [
                    'Ejercicio 1: tabla de pedidos con grupos repetidos (1FN).',
                    'Ejercicio 2: dependencias parciales en clave compuesta (2FN).',
                    'Ejercicio 3: dependencias transitivas entre atributos no clave (3FN).',
                    'Cada ejercicio incluye el diagrama entidad-relación final.',
                ]],
            ]],
            ['Cálculo Diferencial e Integral', 'sebas.c', 'Formulario de derivadas e integrales', 'Una hoja con las fórmulas que más se usan en los parciales.', 120, [
                ['pdf', 'formulario-calculo.pdf', 'Formulario de Cálculo', [
                    'Derivada de x^n: n·x^(n-1)        Integral de x^n: x^(n+1)/(n+1) + C',
                    'Derivada de sen x: cos x          Integral de cos x: sen x + C',
                    'Derivada de e^x: e^x              Integral de e^x: e^x + C',
                    'Derivada de ln x: 1/x             Integral de 1/x: ln|x| + C',
                    'Regla de la cadena: [f(g(x))]\' = f\'(g(x)) · g\'(x)',
                ]],
            ]],
            ['Ingeniería de Requisitos', 'camila.v', 'Plantilla de ERS (IEEE 830)', 'Estructura de secciones de la norma con una breve explicación de cada una.', 15, [
                ['pdf', 'estructura-ieee-830.pdf', 'Estructura de una ERS según IEEE 830', [
                    '1. Introducción: propósito, alcance, definiciones, referencias, visión general.',
                    '2. Descripción general: perspectiva, funciones, usuarios, restricciones.',
                    '3. Requisitos específicos: interfaces, funcionales, no funcionales.',
                    'Cada requisito debe ser verificable, no ambiguo y trazable.',
                ]],
            ]],
            ['Programación Orientada a Objetos', 'joel.m', 'Diagrama de clases del proyecto de ejemplo', 'Diagrama UML que usamos como referencia para el proyecto del primer parcial.', 95, [
                ['png', 'diagrama-clases.png', 560, 360, [
                    [0, 0, 560, 40, [26, 115, 84]],
                    [40, 80, 180, 110, [224, 242, 254]], [340, 80, 180, 110, [237, 233, 254]], [190, 240, 180, 90, [254, 243, 199]],
                    [220, 130, 120, 6, [120, 113, 108]], [276, 190, 6, 50, [120, 113, 108]],
                ]],
            ]],
            ['Estructuras de Datos', 'ana.lu', 'Apuntes de árboles AVL', 'Rotaciones simples y dobles con ejemplos dibujados.', 60, [
                ['pdf', 'apuntes-avl.pdf', 'Árboles AVL', [
                    'Factor de equilibrio = altura(izq) - altura(der), debe estar en {-1, 0, 1}.',
                    'Rotación simple a la derecha: caso izquierda-izquierda.',
                    'Rotación doble izquierda-derecha: caso izquierda-derecha.',
                    'Inserción y eliminación en O(log n).',
                ]],
            ]],
        ];

        foreach ($recursos as [$nombreMateria, $autor, $titulo, $descripcion, $diasAtras, $archivos]) {
            $creado = now()->subDays($diasAtras)->subMinutes(37 * $diasAtras);
            $recurso = Recurso::create([
                'materia_id' => $materia($nombreMateria),
                'user_id' => $usuario($autor),
                'titulo' => $titulo,
                'descripcion' => $descripcion,
                'created_at' => $creado,
                'updated_at' => $creado,
            ]);

            foreach ($archivos as $archivo) {
                $recurso->archivos()->save($archivo[0] === 'pdf'
                    ? ArchivosDeEjemplo::pdf($archivo[1], $archivo[2], $archivo[3])
                    : ArchivosDeEjemplo::png($archivo[1], $archivo[2], $archivo[3], $archivo[4]));
            }
        }
    }
}
