<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversacion extends Model
{
    protected $table = 'conversaciones';

    protected $fillable = ['participante_a', 'participante_b', 'origen', 'resena_id', 'recurso_id'];

    public function primero(): BelongsTo
    {
        return $this->belongsTo(User::class, 'participante_a');
    }

    public function segundo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'participante_b');
    }

    public function incluye(User $usuario): bool
    {
        return $this->participante_a === $usuario->id || $this->participante_b === $usuario->id;
    }

    public function interlocutor(User $usuario): User
    {
        return $this->participante_a === $usuario->id ? $this->segundo : $this->primero;
    }

    public function resena(): BelongsTo
    {
        return $this->belongsTo(Resena::class);
    }

    public function recurso(): BelongsTo
    {
        return $this->belongsTo(Recurso::class);
    }

    public function mensajes(): HasMany
    {
        return $this->hasMany(Mensaje::class);
    }

    /** Para la vista previa de la lista de conversaciones. */
    public function ultimoMensaje(): HasOne
    {
        return $this->hasOne(Mensaje::class)->latestOfMany();
    }
}
