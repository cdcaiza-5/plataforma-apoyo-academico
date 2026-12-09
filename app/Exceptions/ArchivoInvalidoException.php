<?php

namespace App\Exceptions;

class ArchivoInvalidoException extends PlataformaException
{
    public function __construct(string $nombre, string $motivo)
    {
        parent::__construct("El archivo «{$nombre}» fue rechazado: {$motivo}");
    }
}
