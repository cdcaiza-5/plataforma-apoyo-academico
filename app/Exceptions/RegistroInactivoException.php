<?php

namespace App\Exceptions;

use App\Models\Materia;
use App\Models\Profesor;

class RegistroInactivoException extends PlataformaException
{
    public function __construct(Profesor|Materia $registro)
    {
        $tipo = $registro instanceof Profesor ? 'El profesor' : 'La materia';

        parent::__construct("{$tipo} «{$registro->nombre}» está desactivado y no admite nuevas publicaciones");
    }
}
