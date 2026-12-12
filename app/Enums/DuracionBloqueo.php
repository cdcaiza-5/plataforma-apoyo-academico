<?php

namespace App\Enums;

use Carbon\CarbonInterface;

/**
 * Opciones de duración que administración elige al bloquear una cuenta.
 */
enum DuracionBloqueo: string
{
    case Dia = '1';
    case Semana = '7';
    case Mes = '30';
    case Indefinida = 'indefinida';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Dia => '1 día',
            self::Semana => '7 días',
            self::Mes => '30 días',
            self::Indefinida => 'Hasta que se levante',
        };
    }

    /**
     * null: el bloqueo dura hasta que un administrador lo levante.
     */
    public function venceEn(CarbonInterface $desde): ?CarbonInterface
    {
        return $this === self::Indefinida ? null : $desde->copy()->addDays((int) $this->value);
    }
}
