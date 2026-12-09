<?php

namespace App\Exceptions;

class CalificacionInvalidaException extends PlataformaException
{
    public function __construct(int $calificacion)
    {
        parent::__construct("La calificación debe ser un entero de 1 a 5 (se recibió {$calificacion})");
    }
}
