<?php

namespace App\Exceptions;

class TextoVacioException extends PlataformaException
{
    public function __construct(string $campo = 'El texto')
    {
        parent::__construct("{$campo} no puede estar vacío");
    }
}
