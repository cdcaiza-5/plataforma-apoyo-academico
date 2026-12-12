<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ComentarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'resena_id' => $this->resena_id,
            'autor' => $this->nombreAutorPublico(),
            'anonimo' => (bool) $this->anonimo,
            'texto' => $this->texto,
            'publicado_en' => $this->created_at?->toIso8601String(),
            'es_mio' => $this->esDe($request->user('api')),
        ];
    }
}
