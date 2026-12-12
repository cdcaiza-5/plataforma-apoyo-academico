<?php

namespace Database\Factories;

use App\Enums\DuracionBloqueo;
use App\Enums\TipoSancion;
use App\Models\Sancion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sancion>
 */
class SancionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'tipo' => TipoSancion::Advertencia,
            'motivo' => 'Respeta las normas de la comunidad.',
            'vence_en' => now()->addDays(Sancion::DIAS_ADVERTENCIA),
            'impuesta_por' => User::factory()->administrador(),
        ];
    }

    public function bloqueo(DuracionBloqueo $duracion = DuracionBloqueo::Semana): static
    {
        return $this->state(fn () => [
            'tipo' => TipoSancion::Bloqueo,
            'vence_en' => $duracion->venceEn(now()),
        ]);
    }
}
