<?php

namespace App\Models;

use App\Models\Concerns\EsResenable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Profesor extends Model
{
    use EsResenable, HasFactory;

    public const TIPO = 'profesor';

    // Laravel pluralizaría "profesors".
    protected $table = 'profesores';

    protected $fillable = [
        'nombre',
        'departamento',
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

    public function materias(): BelongsToMany
    {
        return $this->belongsToMany(Materia::class, 'materia_profesor')->withPivot('referencia')->orderBy('nombre');
    }

    public function iniciales(): string
    {
        $palabras = preg_split('/\s+/', trim($this->nombre));

        return mb_strtoupper(mb_substr($palabras[0] ?? '', 0, 1).mb_substr($palabras[1] ?? '', 0, 1));
    }
}
