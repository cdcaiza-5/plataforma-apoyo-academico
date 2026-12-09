<?php

namespace Database\Factories;

use App\Models\Comentario;
use App\Models\Resena;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Comentario>
 */
class ComentarioFactory extends Factory
{
    public function definition(): array
    {
        return [
            'resena_id' => Resena::factory(),
            'user_id' => User::factory(),
            'texto' => fake()->sentence(10),
        ];
    }
}
