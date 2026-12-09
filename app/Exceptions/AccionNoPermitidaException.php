<?php

namespace App\Exceptions;

class AccionNoPermitidaException extends PlataformaException
{
    public function __construct(string $mensaje = 'No tienes permiso para realizar esta acción')
    {
        parent::__construct($mensaje);
    }

    public function estadoHttp(): int
    {
        return 403;
    }
}
