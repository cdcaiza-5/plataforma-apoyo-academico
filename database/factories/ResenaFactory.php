<?php

namespace Database\Factories;

use App\Models\Materia;
use App\Models\Profesor;
use App\Models\Resena;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Por defecto la reseña es sobre un profesor. Después de crear reseñas con la
 * fábrica hay que llamar a recalcularPromedio() del objetivo (la fábrica no
 * pasa por ResenaService).
 *
 * @extends Factory<Resena>
 */
class ResenaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'profesor_id' => Profesor::factory(),
            'materia_id' => null,
            'texto' => fake()->paragraph(3),
            'calificacion' => fake()->numberBetween(1, 5),
            'anonima' => false,
        ];
    }

    public function paraProfesor(Profesor $profesor): static
    {
        return $this->state(fn () => ['profesor_id' => $profesor->id, 'materia_id' => null]);
    }

    public function paraMateria(Materia $materia): static
    {
        return $this->state(fn () => ['profesor_id' => null, 'materia_id' => $materia->id]);
    }

    public function anonima(): static
    {
        return $this->state(fn () => ['anonima' => true]);
    }
}
