<?php

namespace App\Exceptions;

class ContenidoNoDisponibleException extends PlataformaException
{
    public function __construct(string $contenido = 'El contenido')
    {
        parent::__construct("{$contenido} ya no está disponible");
    }

    public function estadoHttp(): int
    {
        return 404;
    }
}
