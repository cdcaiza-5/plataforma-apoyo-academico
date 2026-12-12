<?php

namespace Database\Seeders;

/**
 * Carga las cuentas iniciales y prepara el catálogo, las publicaciones y los
 * casos de moderación del entorno local.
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
