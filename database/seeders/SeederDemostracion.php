<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Base de los seeders de demostración: cuentas con contraseña conocida, docentes
 * y asignaciones inventadas, reseñas de ejemplo. Nunca se ejecutan en producción,
 * ni desde DatabaseSeeder ni con db:seed --class.
 */
abstract class SeederDemostracion extends Seeder
{
    public function __invoke(array $parameters = [])
    {
        if (app()->isProduction()) {
            throw new RuntimeException(static::class.' no se ejecuta con APP_ENV=production: '
                .'los datos de demostración incluyen cuentas con contraseña conocida y reseñas inventadas.');
        }

        return parent::__invoke($parameters);
    }
}
