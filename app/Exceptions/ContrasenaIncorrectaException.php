<?php

namespace App\Exceptions;

class ContrasenaIncorrectaException extends PlataformaException
{
    public function __construct()
    {
        parent::__construct('La contraseña actual no es correcta');
    }
}
