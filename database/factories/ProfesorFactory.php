<?php

namespace Database\Factories;

use App\Models\Profesor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profesor>
 */
class ProfesorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nombre' => fake()->randomElement(['Ing.', 'Dr.', 'Dra.', 'Mgtr.']).' '.fake()->unique()->firstName().' '.fake()->lastName(),
            'departamento' => fake()->randomElement([
                'Ciencias de la Computación', 'Ciencias Exactas', 'Eléctrica y Electrónica', 'Ciencias Económicas',
            ]),
            'descripcion' => fake()->optional()->sentence(12),
            'activo' => true,
        ];
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['activo' => false]);
    }
}
