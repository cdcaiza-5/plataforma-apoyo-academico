<?php

namespace App\Exceptions;

use App\Enums\TipoSancion;

class SancionNoVigenteException extends PlataformaException
{
    public function __construct(TipoSancion $tipo)
    {
        parent::__construct($tipo === TipoSancion::Advertencia
            ? 'La cuenta no tiene una advertencia vigente'
            : 'La cuenta no tiene un bloqueo vigente');
    }

    public function estadoHttp(): int
    {
        return 409;
    }
}
