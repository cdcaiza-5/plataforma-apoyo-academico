<?php

namespace App\Models;

use App\Enums\TipoReaccion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Resena extends Model
{
    use HasFactory, SoftDeletes;

    public const NOMBRE_ANONIMO = 'Estudiante anónimo';

    // user_id, profesor_id y materia_id no son asignables en masa: los fija el servicio.
    protected $fillable = [
        'texto',
        'calificacion',
        'anonima',
    ];

    protected function casts(): array
    {
        return [
            'calificacion' => 'integer',
            'anonima' => 'boolean',
            'retirada_por_moderacion' => 'boolean',
        ];
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function profesor(): BelongsTo
    {
        return $this->belongsTo(Profesor::class);
    }

    public function materia(): BelongsTo
    {
        return $this->belongsTo(Materia::class);
    }

    /**
     * Comentarios en orden cronológico (RF-08).
     */
    public function comentarios(): HasMany
    {
        return $this->hasMany(Comentario::class)->orderBy('created_at')->orderBy('id');
    }

    public function reacciones(): HasMany
    {
        return $this->hasMany(Reaccion::class);
    }

    public function archivos(): HasMany
    {
        return $this->hasMany(Archivo::class);
    }

    public function reportes(): HasMany
    {
        return $this->hasMany(Reporte::class);
    }

    /**
     * Profesor o materia reseñado.
     */
    public function objetivo(): Profesor|Materia|null
    {
        return $this->materia_id ? $this->materia : $this->profesor;
    }

    /**
     * Canales públicos de las fichas donde se ve la reseña: la de su objetivo y, si es
     * de un profesor en una materia, también la del profesor.
     *
     * @return list<string>
     */
    public function canales(): array
    {
        $canales = [$this->objetivo()->canal()];

        if ($this->materia_id && $this->profesor_id) {
            $canales[] = $this->profesor->canal();
        }

        return $canales;
    }

    public function tipoObjetivo(): string
    {
        return $this->materia_id ? Materia::TIPO : Profesor::TIPO;
    }

    /**
     * Nombre que ve el público: nunca la identidad de una reseña anónima (RF-14, RNF-04).
     */
    public function nombreAutorPublico(): string
    {
        return $this->anonima ? self::NOMBRE_ANONIMO : ($this->autor?->name ?? 'Usuario');
    }

    public function esDe(?User $usuario): bool
    {
        return $usuario !== null && $this->user_id === $usuario->id;
    }

    public function fueEditada(): bool
    {
        return $this->updated_at && $this->created_at && $this->updated_at->gt($this->created_at);
    }

    /**
     * Total por tipo de reacción (requiere la relación cargada).
     *
     * @return array<string, int>
     */
    public function conteoReacciones(): array
    {
        $conteo = TipoReaccion::conteoVacio();

        foreach ($this->reacciones as $reaccion) {
            $conteo[$reaccion->tipo->value]++;
        }

        return $conteo;
    }

    public function reaccionDe(?User $usuario): ?TipoReaccion
    {
        if ($usuario === null) {
            return null;
        }

        return $this->reacciones->firstWhere('user_id', $usuario->id)?->tipo;
    }
}
