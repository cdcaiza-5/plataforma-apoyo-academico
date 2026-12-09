<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UsuariosSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->administrador()->create([
            'name' => 'admin',
            'email' => 'admin@apoyo.test',
            'created_at' => now()->subMonths(9),
        ]);

        User::factory()->create([
            'name' => 'estudiante',
            'email' => 'estudiante@apoyo.test',
            'created_at' => now()->subMonths(8),
        ]);

        foreach (['mateo.r', 'valeria_g', 'sebas.c', 'dani.p', 'camila.v', 'joel.m', 'ana.lu', 'kevin_t', 'majo.s', 'andres.f', 'nico.b', 'sofi.e'] as $i => $nombre) {
            User::factory()->create([
                'name' => $nombre,
                'email' => "{$nombre}@apoyo.test",
                'created_at' => now()->subMonths(8)->addDays($i * 6),
            ]);
        }
    }
}
