<?php

namespace App\Exceptions;

class CorreoNoEnviadoException extends PlataformaException
{
    public function __construct()
    {
        parent::__construct('No pudimos enviar el código. Intenta de nuevo más tarde');
    }

    public function estadoHttp(): int
    {
        return 503;
    }
}
