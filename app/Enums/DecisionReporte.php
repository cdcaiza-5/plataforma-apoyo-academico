<?php

namespace App\Enums;

enum DecisionReporte: string
{
    case Conservado = 'conservado';
    case Retirado = 'retirado';
    case Advertido = 'advertido';
    case Bloqueado = 'bloqueado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Conservado => 'Contenido conservado',
            self::Retirado => 'Contenido retirado',
            self::Advertido => 'Advertencia enviada',
            self::Bloqueado => 'Cuenta bloqueada',
        };
    }
}
