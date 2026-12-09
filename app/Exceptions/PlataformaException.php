<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Base de todas las excepciones de dominio de la plataforma.
 *
 * Los servicios solo lanzan; cada punto de entrada (controlador web, API,
 * comando) captura esta clase base y traduce el mensaje a su propio canal.
 */
class PlataformaException extends RuntimeException
{
    /**
     * Código HTTP con el que la API comunica el error.
     */
    public function estadoHttp(): int
    {
        return 422;
    }
}
