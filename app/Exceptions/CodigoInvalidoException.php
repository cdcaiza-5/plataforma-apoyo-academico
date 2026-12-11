<?php

namespace App\Exceptions;

class CodigoInvalidoException extends PlataformaException
{
    public function __construct()
    {
        parent::__construct('Código incorrecto, expirado o agotado. Solicita uno nuevo si ya no puedes usarlo');
    }
}
