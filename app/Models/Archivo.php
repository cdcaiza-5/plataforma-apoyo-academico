<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Archivo extends Model
{
    protected $fillable = [
        'nombre_original',
        'ruta',
        'mime',
        'tamano',
    ];

    protected $hidden = [
        'ruta',
    ];

    protected function casts(): array
    {
        return [
            'tamano' => 'integer',
        ];
    }

    public function resena(): BelongsTo
    {
        return $this->belongsTo(Resena::class);
    }

    public function recurso(): BelongsTo
    {
        return $this->belongsTo(Recurso::class);
    }

    public function esImagen(): bool
    {
        return str_starts_with($this->mime, 'image/');
    }

    public function esPdf(): bool
    {
        return $this->mime === 'application/pdf';
    }

    public function tamanoLegible(): string
    {
        $bytes = $this->tamano;

        return match (true) {
            $bytes >= 1048576 => number_format($bytes / 1048576, 1).' MB',
            $bytes >= 1024 => number_format($bytes / 1024, 0).' KB',
            default => $bytes.' B',
        };
    }

    /**
     * Solo se sirven archivos cuya publicación sigue visible.
     */
    public function publicacionVisible(): bool
    {
        if ($this->resena_id) {
            return $this->resena()->exists();
        }

        return $this->recurso()->exists();
    }
}
