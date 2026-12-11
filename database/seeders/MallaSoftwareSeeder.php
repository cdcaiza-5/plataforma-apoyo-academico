<?php

namespace Database\Seeders;

use App\Models\Materia;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Datos base (también en producción): las 48 materias de la malla de Software
 * con sus prerrequisitos, y los docentes del directorio. Si la base ya tenía las
 * materias del catálogo anterior (códigos SOFT-/MATE-/FISI-), conserva sus fichas.
 */
class MallaSoftwareSeeder extends Seeder
{
    /** Descripción de las asignaturas que ya la tenían en el catálogo anterior. */
    private const DESCRIPCIONES = [
        'COMPA0G16' => 'Sistemas distribuidos, WebSockets, servicios, transacciones y despliegue en varios nodos.',
        'COMPA0H02' => 'Modelo relacional, SQL, normalización, transacciones ACID e índices.',
        'COMPA0J08' => 'Clases, herencia, polimorfismo, interfaces y principios SOLID.',
        'COMPA0J09' => 'Listas, pilas, colas, árboles, grafos y análisis de complejidad.',
        'COMPA0G10' => 'Elicitación, especificación IEEE 830, casos de uso y validación.',
        'COMPA0I07' => 'Modelo TCP/IP, enrutamiento, servicios de red y seguridad básica.',
        'EXCTA0501' => 'Estadística descriptiva, distribuciones y pruebas de hipótesis.',
        'EXCTA0001' => 'Cinemática, dinámica y energía.',
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $plan = [
                1 => [
                    ['EXCTA0301', 'Cálculo Diferencial e Integral', [], 'MATE-1101'],
                    ['EXCTA0201', 'Química I', []],
                    ['COMPA0J01', 'Fundamentos de Programación', []],
                    ['EXCTA0302', 'Álgebra Lineal', [], 'MATE-1203'],
                    ['COMPA0G01', 'Fundamentos de la Ingeniería de Software', []],
                    ['CHUMA0100', 'Metodología de la Investigación Científica', []],
                ],
                2 => [
                    ['EXCTA0303', 'Cálculo Vectorial', ['EXCTA0301', 'EXCTA0302']],
                    ['EXCTA0001', 'Física I', ['EXCTA0301', 'EXCTA0302'], 'FISI-1101'],
                    ['EXCTA0401', 'Ecuaciones Diferenciales Ordinarias', ['EXCTA0301', 'EXCTA0302']],
                    ['SEGDA0000', 'Liderazgo', ['CHUMA0100']],
                    ['COMPA0J08', 'Programación Orientada a Objetos', ['COMPA0J01'], 'SOFT-2102'],
                ],
                3 => [
                    ['COMPA0J09', 'Estructura de Datos', ['COMPA0J08'], 'SOFT-2101'],
                    ['COMPA0F03', 'Modelos Discretos para Ingeniería de Software', ['EXCTA0302']],
                    ['EXCTA0501', 'Estadística', ['EXCTA0301', 'EXCTA0302'], 'MATE-2104'],
                    ['EXCTA0402', 'Métodos Numéricos', ['EXCTA0401']],
                    ['TCONA0304', 'Cultura Ambiental', []],
                    ['SEGDA0100', 'Realidad Nacional y Geopolítica', ['SEGDA0000']],
                ],
                4 => [
                    ['COMPA0I01', 'Computación Digital', ['COMPA0F03']],
                    ['COMPA0G07', 'Programación Web', ['COMPA0J09']],
                    ['COMPA0G06', 'Modelos de Procesos de Desarrollo de Software', ['COMPA0G01']],
                    ['COMPA0H02', 'Sistemas de Bases de Datos', ['COMPA0J09', 'COMPA0F03'], 'SOFT-2203'],
                    ['COMPA0G04', 'Ingeniería de Usabilidad', ['COMPA0G01']],
                    ['COMPA0J11', 'Computación Paralela', ['COMPA0J09']],
                ],
                5 => [
                    ['COMPA0H04', 'Sistemas Avanzados de Bases de Datos', ['COMPA0H02']],
                    ['COMPA0G09', 'Desarrollo Web Avanzado', ['COMPA0G07', 'COMPA0G06']],
                    ['COMPA0G10', 'Ingeniería de Requisitos de Software', ['COMPA0G06'], 'SOFT-3201'],
                    ['COMPA0J13', 'Computación Gráfica', ['EXCTA0303', 'EXCTA0001']],
                    ['COMPA0K01', 'Investigación en la Ingeniería de Software', ['CHUMA0100']],
                    ['COMPA0I07', 'Redes de Computadores', ['COMPA0I01'], 'SOFT-3105'],
                ],
                6 => [
                    ['COMPA0L03', 'Aplicaciones Basadas en el Conocimiento', ['COMPA0J09', 'COMPA0F03']],
                    ['COMPA0G15', 'Pruebas de Software', ['COMPA0G10']],
                    ['COMPA0G11', 'Análisis y Diseño de Software', ['COMPA0G10']],
                    ['COMPA0I08', 'Sistemas Operativos', ['COMPA0I07']],
                    ['COMPA0K03', 'Lectura y Escritura de Textos Académicos', ['COMPA0K01']],
                    ['COMPA0G12', 'Desarrollo de Aplicaciones Móviles', ['COMPA0G09']],
                    ['PRAC-COM', 'Prácticas de Servicio Comunitario', []],
                ],
                7 => [
                    ['COMPA0G18', 'Aseguramiento de la Calidad de Software', ['COMPA0G15']],
                    ['COMPA0G16', 'Aplicaciones Distribuidas', ['COMPA0G09'], 'SOFT-3104'],
                    ['COMPA0I09', 'Ingeniería de la Seguridad del Software', ['COMPA0I08']],
                    ['COMPA0J14', 'Desarrollo de Videojuegos', ['COMPA0L03', 'COMPA0J13']],
                    ['COMPA0G19', 'Desarrollo de Software Seguro', ['COMPA0G15', 'COMPA0G11']],
                    ['PRAC-LAB', 'Prácticas Laborales', []],
                ],
                8 => [
                    ['COMPA0G23', 'Construcción y Evolución del Software', ['COMPA0G18']],
                    ['COMPA0G21', 'Arquitectura de Software', ['COMPA0G16', 'COMPA0G19']],
                    ['COMPA0G24', 'Desarrollo de Software Aplicado al Dominio de la Interculturalidad', ['COMPA0I09']],
                    // La ficha de Gestión escribe COMPAG018. La asignatura de origen usa COMPA0G18.
                    ['CADMA0G00', 'Gestión y Emprendimiento', ['COMPA0G18']],
                    ['COMPA0G25', 'Gestión de Proyectos de Software', ['COMPA0G11']],
                    ['COMPA0K05', 'MIC – PI Profesionalizante', ['COMPA0G18', 'COMPA0G16', 'COMPA0I09', 'COMPA0J14', 'COMPA0G19', 'PRAC-COM', 'PRAC-LAB']],
                ],
            ];

            $ids = [];
            $importadas = [];
            foreach ($plan as $semestre => $filas) {
                foreach ($filas as $fila) {
                    [$codigo, $nombre, $requisitos, $anterior] = $fila + [3 => null];
                    $materia = Materia::where('codigo', $codigo)->first();
                    if (! $materia) {
                        $materia = $anterior ? Materia::where('codigo', $anterior)->first() : null;
                        $materia ??= Materia::whereRaw('lower(nombre) = lower(?)', [$nombre])->first() ?? new Materia;
                        $datos = ['codigo' => $codigo, 'nombre' => $nombre, 'semestre' => $semestre, 'activo' => true];
                        if ($semestre === 1 && $codigo !== 'COMPA0G01') {
                            $datos['descripcion'] = 'Requisito indicado por la malla: nivelación.';
                        } elseif (str_starts_with($codigo, 'PRAC-')) {
                            $datos['descripcion'] = 'Actividad curricular. El código es una referencia interna del catálogo.';
                        } elseif (isset(self::DESCRIPCIONES[$codigo])) {
                            $datos['descripcion'] = self::DESCRIPCIONES[$codigo];
                        }
                        $materia->forceFill($datos)->save();
                        $importadas[$codigo] = $requisitos;
                    }
                    $ids[$codigo] = $materia->id;
                }
            }

            foreach ($importadas as $codigo => $requisitos) {
                Materia::findOrFail($ids[$codigo])->prerrequisitos()->sync(array_map(fn ($id) => $ids[$id], $requisitos));
            }
        });

        $this->call(DocentesSoftwareSeeder::class);
    }
}
