<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class UsuariosSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('UsuariosSeeder no se ejecuta con APP_ENV=production: las cuentas iniciales comparten una contraseña.');
        }

        $this->crearCuenta('admin', now()->subMonths(9), administrador: true);

        $estudiantes = [
            'estudiante', 'mateo.r', 'valeria_g', 'sebas.c', 'dani.p', 'camila.v',
            'joel.m', 'ana.lu', 'kevin_t', 'majo.s', 'andres.f', 'nico.b', 'sofi.e',
            'lucia.m', 'ivan.p', 'ximena_r', 'emilio.v', 'renata.s', 'pablo.g',
            'ines.c', 'gabriel.t',
        ];

        foreach ($estudiantes as $i => $nombre) {
            $this->crearCuenta($nombre, now()->subMonths(8)->addDays($i * 6));
        }
    }

    private function crearCuenta(string $nombre, \DateTimeInterface $creado, bool $administrador = false): void
    {
        $fabrica = User::factory();
        $datos = ($administrador ? $fabrica->administrador() : $fabrica)->raw([
            'name' => $nombre,
            'email' => "{$nombre}@apoyo.test",
            'created_at' => $creado,
        ]);

        User::unguarded(fn () => User::firstOrCreate(['email' => $datos['email']], $datos));
    }
}
