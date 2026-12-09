<?php

namespace App\Enums;

enum DecisionReporte: string
{
    case Conservado = 'conservado';
    case Retirado = 'retirado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Conservado => 'Contenido conservado',
            self::Retirado => 'Contenido retirado',
        };
    }
}
