<?php

namespace Database\Factories;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Contraseña compartida por las cuentas de prueba (se hashea una sola vez).
     */
    protected static ?string $password;

    public function definition(): array
    {
        return [
            // Nombre de usuario público: solo letras, números, punto, guion y guion bajo.
            'name' => Str::of(fake()->unique()->userName())->replaceMatches('/[^\pL\pN._-]/u', '')->limit(30, '')->toString(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'rol' => Rol::Estudiante,
            'remember_token' => Str::random(10),
        ];
    }

    public function administrador(): static
    {
        return $this->state(fn () => ['rol' => Rol::Administrador]);
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }
}
