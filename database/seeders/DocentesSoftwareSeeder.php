<?php

namespace Database\Seeders;

use App\Models\Materia;
use App\Models\Profesor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DocentesSoftwareSeeder extends Seeder
{
    public function run(): void
    {
        // El directorio da áreas académicas. Las asociaciones de catálogo sirven de referencia.
        $directorio = json_decode(file_get_contents(__DIR__.'/datos/docentes-espe.json'), true, flags: JSON_THROW_ON_ERROR);
        $alias = [
            'ARAUJO SANDOVAL ORLEN ISMAEL' => 'Ing. Orlen Araujo',
            'CAMPANA ORTEGA EDUARDO MAURICIO' => 'Ing. Mauricio Campaña',
            'GUALOTUÑA ALVAREZ TATIANA MARISOL' => 'Ing. Tatiana Gualotuña',
            'LASCANO JORGE EDISON' => 'Ing. Edison Lascano',
            'TAPIA LEON FREDDY MAURICIO' => 'Freddy Mauricio Tapia León',
        ];

        DB::transaction(function () use ($directorio, $alias) {
            $porArea = [];
            foreach ($directorio as ['nombre' => $nombre, 'area' => $areas]) {
                $profesor = Profesor::firstOrCreate(['nombre' => $alias[$nombre] ?? Str::title($nombre)], [
                    'departamento' => 'Ciencias de la Computación',
                    'descripcion' => 'Área en el directorio de la ESPE: '.$areas.'.',
                ]);
                if ($profesor->activo || $profesor->wasRecentlyCreated) {
                    foreach (explode(', ', $areas) as $area) {
                        $porArea[$area][] = $profesor->id;
                    }
                }
            }

            foreach (['Ing. Jacobo Mera', 'Ing. Sergio Castillo'] as $nombre) {
                $profesor = Profesor::firstOrCreate(['nombre' => $nombre], ['departamento' => 'Ciencias Exactas']);
                if ($profesor->activo || $profesor->wasRecentlyCreated) {
                    $porArea['Ciencias Exactas'][] = $profesor->id;
                }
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
        });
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
