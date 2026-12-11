<?php

namespace Database\Seeders;

use App\Models\Archivo;
use App\Models\Materia;
use App\Services\ArchivoService;
use App\Models\Profesor;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Datos de ejemplo (ficticios). Todas las cuentas usan la contraseña "password".
     */
    public function run(): void
    {
        // Tras migrate:fresh los archivos del disco quedan huérfanos: se limpian.
        if (Archivo::count() === 0) {
            Storage::disk(ArchivoService::DISCO)->deleteDirectory('archivos');
        }

        Model::unguarded(function () {
            $this->call([
                UsuariosSeeder::class,
                CatalogoSeeder::class,
                ResenasSeeder::class,
                RecursosSeeder::class,
                ModeracionSeeder::class,
                MallaSoftwareSeeder::class,
            ]);
        });

        // Los seeders insertan directo (sin ResenaService): se recalculan los promedios al final.
        Profesor::all()->each->recalcularPromedio();
        Materia::all()->each->recalcularPromedio();
    }
}
