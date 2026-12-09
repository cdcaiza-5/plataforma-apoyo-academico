<?php

namespace App\Enums;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Criterios de ordenamiento de reseñas (RF-16). Solo ordena, no filtra.
 */
enum OrdenResenas: string
{
    case Recientes = 'recientes';
    case Antiguas = 'antiguas';
    case Mayor = 'mayor';
    case Menor = 'menor';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Recientes => 'Más recientes',
            self::Antiguas => 'Más antiguas',
            self::Mayor => 'Mayor calificación',
            self::Menor => 'Menor calificación',
        };
    }

    public static function desde(?string $valor): self
    {
        return self::tryFrom((string) $valor) ?? self::Recientes;
    }

    public function aplicar(Builder|Relation $consulta): Builder|Relation
    {
        return match ($this) {
            self::Recientes => $consulta->orderByDesc('created_at')->orderByDesc('id'),
            self::Antiguas => $consulta->orderBy('created_at')->orderBy('id'),
            self::Mayor => $consulta->orderByDesc('calificacion')->orderByDesc('created_at'),
            self::Menor => $consulta->orderBy('calificacion')->orderByDesc('created_at'),
        };
    }
}
