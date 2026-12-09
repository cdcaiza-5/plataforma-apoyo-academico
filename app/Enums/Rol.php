<?php

namespace App\Enums;

enum Rol: string
{
    case Estudiante = 'estudiante';
    case Administrador = 'administrador';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Estudiante => 'Estudiante',
            self::Administrador => 'Administrador',
        };
    }
}
