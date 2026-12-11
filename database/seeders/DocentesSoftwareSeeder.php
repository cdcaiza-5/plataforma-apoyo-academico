<?php

namespace Database\Seeders;

use App\Models\Profesor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Datos base (también en producción): los docentes del directorio público de la
 * ESPE, solo con nombre y área. No los asigna a materias: eso lo hace el
 * administrador con las asignaciones reales, o DocentesDemostracionSeeder en la demo.
 */
class DocentesSoftwareSeeder extends Seeder
{
    private const ALIAS = [
        'ARAUJO SANDOVAL ORLEN ISMAEL' => 'Ing. Orlen Araujo',
        'CAMPANA ORTEGA EDUARDO MAURICIO' => 'Ing. Mauricio Campaña',
        'GUALOTUÑA ALVAREZ TATIANA MARISOL' => 'Ing. Tatiana Gualotuña',
        'LASCANO JORGE EDISON' => 'Ing. Edison Lascano',
        'TAPIA LEON FREDDY MAURICIO' => 'Freddy Mauricio Tapia León',
    ];

    public function run(): void
    {
        DB::transaction(function () {
            foreach (self::directorio() as $nombre => $areas) {
                Profesor::firstOrCreate(['nombre' => $nombre], [
                    'departamento' => 'Ciencias de la Computación',
                    'descripcion' => 'Área en el directorio de la ESPE: '.implode(', ', $areas).'.',
                ]);
            }
        });
    }

    /**
     * Nombre con el que aparece cada docente => sus áreas académicas en el directorio.
     *
     * @return array<string, list<string>>
     */
    public static function directorio(): array
    {
        $directorio = json_decode(file_get_contents(__DIR__.'/datos/docentes-espe.json'), true, flags: JSON_THROW_ON_ERROR);
        $docentes = [];
        foreach ($directorio as ['nombre' => $nombre, 'area' => $areas]) {
            $docentes[self::ALIAS[$nombre] ?? Str::title($nombre)] = explode(', ', $areas);
        }

        return $docentes;
    }
}
