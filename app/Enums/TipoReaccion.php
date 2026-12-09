<?php

namespace App\Enums;

/**
 * Conjunto fijo de emojis para reaccionar a una reseña (RF-09).
 */
enum TipoReaccion: string
{
    case Util = 'util';
    case MeEncanta = 'me_encanta';
    case Divertido = 'divertido';
    case Sorpresa = 'sorpresa';
    case Desacuerdo = 'desacuerdo';

    public function emoji(): string
    {
        return match ($this) {
            self::Util => '👍',
            self::MeEncanta => '❤️',
            self::Divertido => '😂',
            self::Sorpresa => '😮',
            self::Desacuerdo => '👎',
        };
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Util => 'Útil',
            self::MeEncanta => 'Me encanta',
            self::Divertido => 'Divertido',
            self::Sorpresa => 'Sorprendente',
            self::Desacuerdo => 'En desacuerdo',
        };
    }

    /**
     * Conteo en cero de todos los tipos, en el orden en que se muestran.
     *
     * @return array<string, int>
     */
    public static function conteoVacio(): array
    {
        return array_fill_keys(array_column(self::cases(), 'value'), 0);
    }
}
