<?php

namespace App\Models;

use App\Enums\TipoReaccion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reaccion extends Model
{
    protected $table = 'reacciones';

    protected $fillable = [
        'tipo',
    ];

    protected function casts(): array
    {
        return [
            'tipo' => TipoReaccion::class,
        ];
    }

    public function resena(): BelongsTo
    {
        return $this->belongsTo(Resena::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
