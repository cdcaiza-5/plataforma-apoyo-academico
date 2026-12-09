<?php

namespace App\Exceptions;

class CorreoDuplicadoException extends PlataformaException
{
    public function __construct()
    {
        parent::__construct('Ya existe una cuenta registrada con ese correo');
    }
}
