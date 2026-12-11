<?php

namespace App\Exceptions;

/**
 * Un prerrequisito debe ser de un semestre anterior y una materia habilitada, de uno posterior.
 */
class PrerrequisitoInvalidoException extends PlataformaException
{
    public function __construct(public readonly bool $posteriores)
    {
        parent::__construct('Selecciona materias de semestres '.($posteriores ? 'posteriores' : 'anteriores'));
    }
}
