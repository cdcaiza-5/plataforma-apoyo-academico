<?php

namespace App\Exceptions;

use Throwable;

class TokenInvalidoException extends PlataformaException
{
    public function __construct(public readonly string $motivo, ?Throwable $previa = null)
    {
        parent::__construct("Token inválido: {$motivo}", 0, $previa);
    }

    public function estadoHttp(): int
    {
        return 401;
    }
}
