<?php

namespace App\Exceptions;

class DocenteNoAsignadoException extends PlataformaException
{
    public function __construct()
    {
        parent::__construct('Selecciona un profesor activo asignado a esta materia');
    }
}
