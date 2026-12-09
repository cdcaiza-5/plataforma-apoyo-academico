<?php

namespace App\Exceptions;

class NombreDuplicadoException extends PlataformaException
{
    public function __construct(string $catalogo, string $nombre)
    {
        parent::__construct("Ya existe {$catalogo} con el nombre «{$nombre}»");
    }
}
