<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReporteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'contenido' => [
                'tipo' => substr($this->columnaContenido(), 0, -3),
                'id' => $this->{$this->columnaContenido()},
                'texto' => $this->contenido()?->texto,
                'retirado' => ! $this->mensaje_id && (bool) $this->contenido()?->trashed(),
            ],
            'motivo' => $this->motivo->value,
            'motivo_texto' => $this->motivo->etiqueta(),
            'detalle' => $this->detalle,
            'reportado_por' => $this->reportante?->name,
            'estado' => $this->estado->value,
            'decision' => $this->decision?->value,
            'creado_en' => $this->created_at?->toIso8601String(),
        ];
    }
}
