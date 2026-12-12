<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Comentario extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'texto',
    ];

    protected function casts(): array
    {
        return [
            'anonimo' => 'boolean',
            'retirado_por_moderacion' => 'boolean',
        ];
    }

    public function resena(): BelongsTo
    {
        return $this->belongsTo(Resena::class);
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function nombreAutorPublico(): string
    {
        return $this->anonimo ? Resena::NOMBRE_ANONIMO : ($this->autor?->name ?? 'Usuario');
    }

    public function esDe(?User $usuario): bool
    {
        return $usuario !== null && $this->user_id === $usuario->id;
    }
}
