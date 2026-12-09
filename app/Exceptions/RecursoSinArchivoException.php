<?php

namespace App\Exceptions;

class RecursoSinArchivoException extends PlataformaException
{
    public function __construct()
    {
        parent::__construct('Un recurso debe incluir al menos un archivo PDF, JPG o PNG');
    }
}
