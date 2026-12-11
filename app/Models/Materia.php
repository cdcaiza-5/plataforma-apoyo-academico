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
        'semestre',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'promedio' => 'float',
            'total_resenas' => 'integer',
            'semestre' => 'integer',
        ];
    }

    public function profesores(): BelongsToMany
    {
        return $this->belongsToMany(Profesor::class, 'materia_profesor')->withPivot('referencia')->orderBy('nombre');
    }

    public function recursos(): HasMany
    {
        return $this->hasMany(Recurso::class);
    }

    public function prerrequisitos(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'materia_prerrequisito', 'materia_id', 'prerrequisito_id')
            ->orderBy('semestre')->orderBy('nombre');
    }

    public function habilita(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'materia_prerrequisito', 'prerrequisito_id', 'materia_id')
            ->orderBy('semestre')->orderBy('nombre');
    }
}
