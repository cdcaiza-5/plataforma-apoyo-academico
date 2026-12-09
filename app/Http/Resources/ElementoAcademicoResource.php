<?php

namespace App\Http\Resources;

use App\Models\Profesor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Profesor o materia del catálogo.
 */
class ElementoAcademicoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $esProfesor = $this->resource instanceof Profesor;

        return [
            'id' => $this->id,
            'tipo' => $this->tipo(),
            'nombre' => $this->nombre,
            'departamento' => $this->when($esProfesor, $this->departamento),
            'codigo' => $this->when(! $esProfesor, $this->codigo),
            'descripcion' => $this->descripcion,
            'activo' => $this->activo,
            'promedio' => $this->tieneCalificaciones() ? round($this->promedio, 1) : null,
            'promedio_texto' => $this->promedioTexto(),
            'total_resenas' => $this->total_resenas,
            'canal_tiempo_real' => $this->canal(),
        ];
    }
}
