<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ResenaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $usuario = $request->user('api');

        return [
            'id' => $this->id,
            'objetivo' => [
                'tipo' => $this->tipoObjetivo(),
                'id' => $this->materia_id ?? $this->profesor_id,
                'nombre' => $this->objetivo()?->nombre,
            ],
            'profesor_id' => $this->profesor_id,
            'es_demostracion' => $this->clave_demo !== null,
            // Anónima: ni nombre ni id del autor (RF-14, RNF-04).
            'autor' => $this->nombreAutorPublico(),
            'anonima' => $this->anonima,
            'texto' => $this->texto,
            'calificacion' => $this->calificacion,
            'publicada_en' => $this->created_at?->toIso8601String(),
            'editada' => $this->fueEditada(),
            'es_mia' => $this->esDe($usuario),
            'reacciones' => $this->whenLoaded('reacciones', fn () => $this->conteoReacciones()),
            'mi_reaccion' => $this->whenLoaded('reacciones', fn () => $this->reaccionDe($usuario)?->value),
            'archivos' => ArchivoResource::collection($this->whenLoaded('archivos')),
            'comentarios' => ComentarioResource::collection($this->whenLoaded('comentarios')),
        ];
    }
}
