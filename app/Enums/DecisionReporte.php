<?php

namespace App\Enums;

/**
 * Qué pasa con el contenido reportado. La sanción a la cuenta del autor,
 * si la hay, se registra aparte (tabla sanciones).
 */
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
