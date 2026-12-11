<?php

namespace Database\Seeders;

use App\Models\Materia;
use App\Models\Profesor;
use Illuminate\Support\Facades\DB;

/**
 * Solo demostración: docentes ficticios y asignaciones docente–materia inventadas
 * (marcadas como «referencia»), para que cada materia tenga al menos dos docentes
 * y las reseñas de ejemplo puedan nombrar a un profesor dentro de una materia.
 */
class DocentesDemostracionSeeder extends SeederDemostracion
{
    /** Docentes ficticios del catálogo original, con las materias de la malla que dictan. */
    private const FICTICIOS = [
        ['Ing. Andrea Villacís', 'Ciencias de la Computación', 'Docente de bases de datos y desarrollo backend. Tutorías los martes en la tarde.', ['COMPA0H02', 'COMPA0G16']],
        ['Dr. Mauricio Salazar', 'Ciencias Exactas', 'Doctor en Matemática Aplicada. Coordina el área de cálculo.', ['EXCTA0301', 'EXCTA0302']],
        ['Ing. Paola Benítez', 'Ciencias de la Computación', 'Especialista en arquitectura de software y sistemas distribuidos.', ['COMPA0G16', 'COMPA0J08']],
        ['Mgtr. Diego Paredes', 'Ciencias de la Computación', 'Ingeniero de requisitos con experiencia en la industria.', ['COMPA0G10']],
        ['Dra. Lucía Ortega', 'Ciencias Exactas', 'Investigadora en estadística aplicada y ciencia de datos.', ['EXCTA0501']],
        ['Ing. Fernando Cárdenas', 'Eléctrica y Electrónica', 'Instructor certificado en redes y telecomunicaciones.', ['COMPA0I07']],
        ['Ing. Gabriela Montalvo', 'Ciencias de la Computación', 'Docente de programación; organiza el club de programación competitiva.', ['COMPA0J09', 'COMPA0J08']],
        ['Dr. Ramiro Espinosa', 'Ciencias Exactas', 'Profesor de álgebra con más de 20 años de docencia.', ['EXCTA0302', 'EXCTA0301']],
        ['Mgtr. Sofía Andrade', 'Ciencias de la Computación', 'Desarrolladora web y docente de proyectos integradores.', ['COMPA0J08', 'COMPA0G16']],
        ['Ing. Héctor Mora', 'Ciencias Exactas', 'Ya no forma parte de la planta docente.', ['EXCTA0001'], false],
    ];

    /** Docentes que nombran las reseñas de ejemplo, con las materias donde las reciben. */
    private const NOMBRADOS = [
        ['Ing. Mauricio Campaña', 'Ciencias de la Computación', ['COMPA0G07', 'COMPA0G09', 'COMPA0G15', 'COMPA0G21']],
        ['Ing. Orlen Araujo', 'Ciencias de la Computación', ['COMPA0J09']],
        ['Ing. David Villacís', 'Ciencias de la Computación', ['COMPA0J09']],
        ['Ing. Edison Lascano', 'Ciencias de la Computación', ['COMPA0J08']],
        ['Ing. Tatiana Gualotuña', 'Ciencias de la Computación', ['COMPA0J08']],
        ['Ing. Jacobo Mera', 'Ciencias Exactas', ['EXCTA0301', 'EXCTA0303']],
        ['Ing. Sergio Castillo', 'Ciencias Exactas', ['EXCTA0302', 'EXCTA0001']],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $materias = Materia::pluck('id', 'codigo');
            $ids = fn (array $codigos) => array_map(fn ($codigo) => $materias[$codigo], $codigos);

            foreach (self::FICTICIOS as $datos) {
                [$nombre, $departamento, $descripcion, $codigos] = $datos;
                $profesor = Profesor::firstOrCreate(['nombre' => $nombre], [
                    'departamento' => $departamento,
                    'descripcion' => $descripcion,
                    'activo' => $datos[4] ?? true,
                ]);
                $profesor->materias()->syncWithoutDetaching($ids($codigos));
            }

            foreach (self::NOMBRADOS as [$nombre, $departamento, $codigos]) {
                $profesor = Profesor::firstOrCreate(['nombre' => $nombre], ['departamento' => $departamento]);
                $profesor->materias()->syncWithoutDetaching(array_fill_keys($ids($codigos), ['referencia' => true]));
            }

            $this->completarDosDocentesPorMateria();
        });
    }

    /**
     * Rota a los docentes del directorio por área hasta que cada materia tenga dos activos.
     */
    private function completarDosDocentesPorMateria(): void
    {
        $porArea = [];
        foreach (DocentesSoftwareSeeder::directorio() as $nombre => $areas) {
            $profesor = Profesor::where('nombre', $nombre)->first();
            if ($profesor?->activo) {
                foreach ($areas as $area) {
                    $porArea[$area][] = $profesor->id;
                }
            }
        }
        foreach (['Ing. Jacobo Mera', 'Ing. Sergio Castillo'] as $nombre) {
            $porArea['Ciencias Exactas'][] = Profesor::where('nombre', $nombre)->value('id');
        }

        $candidatos = array_values(array_unique(array_merge(...array_values($porArea))));
        $rotacion = [];
        foreach (Materia::with('profesores')->orderBy('semestre')->orderBy('id')->get() as $materia) {
            $area = $this->areaDe($materia->codigo ?? '');
            $existentes = $materia->profesores->modelKeys();
            $faltantes = max(0, 2 - $materia->profesores->where('activo', true)->count());
            while ($faltantes > 0) {
                $lista = $porArea[$area] ?? [];
                $punto = ($rotacion[$area] ?? 0) % max(1, count($lista));
                $ordenados = array_merge(array_slice($lista, $punto), array_slice($lista, 0, $punto), $candidatos);
                $disponibles = array_diff($ordenados, $existentes);
                if ($disponibles === []) {
                    throw new \RuntimeException("No hay dos docentes activos disponibles para {$materia->nombre}.");
                }
                $elegido = reset($disponibles);
                $materia->profesores()->attach($elegido, ['referencia' => true]);
                $existentes[] = $elegido;
                $rotacion[$area] = ($rotacion[$area] ?? 0) + 1;
                $faltantes--;
            }
        }
    }

    private function areaDe(string $codigo): string
    {
        return match (true) {
            str_starts_with($codigo, 'EXCTA') => 'Ciencias Exactas',
            str_starts_with($codigo, 'COMPA0I') => 'Infraestructura de TI y Seguridad',
            str_starts_with($codigo, 'COMPA0J') => 'Programación',
            str_starts_with($codigo, 'COMPA0L'), str_starts_with($codigo, 'COMPA0H') => 'Inteligencia Artificial y Analítica de Datos',
            str_starts_with($codigo, 'COMPA0F'), in_array($codigo, ['COMPA0G01', 'COMPA0G04', 'COMPA0G06', 'COMPA0G10', 'COMPA0G11', 'COMPA0G18'], true) => 'Fundamentos de Software',
            str_starts_with($codigo, 'COMPA0G') => 'Desarrollo Software',
            default => 'Tecnología Informática Aplicada',
        };
    }
}
