<?php

namespace App\Enums;

enum MotivoReporte: string
{
    case Ofensivo = 'ofensivo';
    case Falso = 'falso';
    case Spam = 'spam';
    case DatosPersonales = 'datos_personales';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Ofensivo => 'Lenguaje ofensivo o irrespetuoso',
            self::Falso => 'Información falsa o engañosa',
            self::Spam => 'Spam o publicidad',
            self::DatosPersonales => 'Expone datos personales',
            self::Otro => 'Otro motivo',
        };
    }
}
