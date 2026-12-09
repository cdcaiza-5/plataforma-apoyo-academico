<?php

namespace App\Enums;

enum EstadoReporte: string
{
    case Pendiente = 'pendiente';
    case Resuelto = 'resuelto';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Resuelto => 'Resuelto',
        };
    }
}
