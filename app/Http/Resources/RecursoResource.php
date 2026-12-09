<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RecursoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'materia_id' => $this->materia_id,
            'titulo' => $this->titulo,
            'descripcion' => $this->descripcion,
            'autor' => $this->autor?->name,
            'publicado_en' => $this->created_at?->toIso8601String(),
            'archivos' => ArchivoResource::collection($this->whenLoaded('archivos')),
        ];
    }
}
