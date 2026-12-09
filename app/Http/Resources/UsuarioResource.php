<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Datos de la propia cuenta: el correo solo se entrega a su dueño.
 */
class UsuarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->name,
            'email' => $this->when($request->user('api')?->id === $this->id, $this->email),
            'rol' => $this->rol->value,
            'creado_en' => $this->created_at?->toIso8601String(),
        ];
    }
}
