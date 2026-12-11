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
     * Datos base (malla y docentes del directorio) en todos los entornos; encima,
     * los de demostración, salvo con APP_ENV=production. En producción no hay
     * cuentas: el administrador se crea con «php artisan admin:crear».
     */
    public function run(): void
    {
        // Tras migrate:fresh los archivos del disco quedan huérfanos: se limpian.
        if (Archivo::count() === 0) {
            Storage::disk(ArchivoService::DISCO)->deleteDirectory('archivos');
        }

        Model::unguarded(function () {
            $this->call(MallaSoftwareSeeder::class);

            if (! app()->isProduction()) {
                $this->call(DemostracionSeeder::class);
            }
        });

        // Los seeders insertan directo (sin ResenaService): se recalculan los promedios al final.
        Profesor::all()->each->recalcularPromedio();
        Materia::all()->each->recalcularPromedio();

        if (app()->isProduction()) {
            $this->command?->info('Datos base cargados, sin datos de demostración. Crea el administrador con: php artisan admin:crear');
        }
    }
}
