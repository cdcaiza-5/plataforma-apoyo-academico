<?php

namespace Database\Factories;

use App\Models\Materia;
use App\Models\Recurso;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Recurso>
 */
class RecursoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'materia_id' => Materia::factory(),
            'titulo' => ucfirst(fake()->words(4, true)),
            'descripcion' => fake()->optional()->sentence(12),
        ];
    }
}
