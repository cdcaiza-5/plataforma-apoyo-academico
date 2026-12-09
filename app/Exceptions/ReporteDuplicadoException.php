<?php

namespace App\Exceptions;

class ReporteDuplicadoException extends PlataformaException
{
    public function __construct()
    {
        parent::__construct('Ya reportaste este contenido; el equipo de moderación lo revisará');
    }
}
