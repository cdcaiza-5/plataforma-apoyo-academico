<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ArchivoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // La ruta interna nunca sale del servidor.
        return [
            'id' => $this->id,
            'nombre' => $this->nombre_original,
            'mime' => $this->mime,
            'tamano' => $this->tamano,
            'url_ver' => route('archivos.ver', $this->resource),
            'url_descargar' => route('archivos.descargar', $this->resource),
        ];
    }
}
