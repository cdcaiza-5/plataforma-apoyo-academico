<?php

namespace App\Models;

use App\Models\Concerns\EsResenable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Materia extends Model
{
    use EsResenable, HasFactory;

    public const TIPO = 'materia';

    protected $fillable = [
        'nombre',
        'codigo',
        'descripcion',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'promedio' => 'float',
            'total_resenas' => 'integer',
        ];
    }

    public function profesores(): BelongsToMany
    {
        return $this->belongsToMany(Profesor::class, 'materia_profesor')->orderBy('nombre');
    }

    public function recursos(): HasMany
    {
        return $this->hasMany(Recurso::class);
    }
}
