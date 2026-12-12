<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdjuntoMensaje extends Model
{
    public $timestamps = false;

    protected $table = 'adjuntos_mensaje';

    protected $fillable = ['nombre_original', 'ruta', 'mime', 'tamano'];

    public function esImagen(): bool
    {
        return str_starts_with($this->mime, 'image/');
    }
}
