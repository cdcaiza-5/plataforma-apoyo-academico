<?php

namespace App\Enums;

enum TipoSancion: string
{
    case Advertencia = 'advertencia';
    case Bloqueo = 'bloqueo';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Advertencia => 'Advertencia',
            self::Bloqueo => 'Bloqueo',
        };
    }
}
