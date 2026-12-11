<?php

namespace Database\Seeders;

/**
 * Datos de demostración, sobre los datos base: cuentas (todas con la contraseña
 * «password»), docentes y asignaciones inventadas, recursos, reseñas de ejemplo
 * y casos de moderación. Nunca en producción (ver SeederDemostracion).
 */
class DemostracionSeeder extends SeederDemostracion
{
    public function run(): void
    {
        $this->call([
            UsuariosSeeder::class,
            DocentesDemostracionSeeder::class,
            RecursosSeeder::class,
            ResenasSeeder::class,
            ModeracionSeeder::class,
        ]);
    }
}
