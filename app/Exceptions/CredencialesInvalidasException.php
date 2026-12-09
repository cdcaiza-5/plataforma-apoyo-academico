<?php

namespace App\Exceptions;

class CredencialesInvalidasException extends PlataformaException
{
    public function __construct()
    {
        // Mismo mensaje para correo inexistente y contraseña errónea:
        // no se revela qué cuentas existen.
        parent::__construct('El correo o la contraseña no son correctos');
    }

    public function estadoHttp(): int
    {
        return 401;
    }
}
