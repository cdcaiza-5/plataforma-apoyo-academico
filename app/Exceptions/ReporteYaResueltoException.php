<?php

namespace App\Exceptions;

class ReporteYaResueltoException extends PlataformaException
{
    public function __construct()
    {
        parent::__construct('Este reporte ya fue resuelto por otro administrador');
    }

    public function estadoHttp(): int
    {
        return 409;
    }
}
