<?php

namespace App\Models;

use App\Enums\TipoSancion;
use Database\Factories\SancionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Advertencia o bloqueo de una cuenta. Vence sola en vence_en (sin tarea
 * programada: cada consulta compara con la hora actual) o cuando un
 * administrador la levanta. Las vencidas y levantadas quedan como historial.
 */
class Sancion extends Model
{
    /** @use HasFactory<SancionFactory> */
    use HasFactory;

    /** Días que se muestra una advertencia. */
    public const DIAS_ADVERTENCIA = 30;

    protected $table = 'sanciones';

    protected $fillable = [
        'tipo',
        'motivo',
        'vence_en',
    ];

    protected function casts(): array
    {
        return [
            'tipo' => TipoSancion::class,
            'vence_en' => 'datetime',
            'levantada_en' => 'datetime',
        ];
    }

    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function administrador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'impuesta_por');
    }

    public function levantador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'levantada_por');
    }

    public function reporte(): BelongsTo
    {
        return $this->belongsTo(Reporte::class);
    }

    public function scopeVigentes(Builder $consulta): Builder
    {
        return $consulta->whereNull('levantada_en')
            ->where(fn ($q) => $q->whereNull('vence_en')->orWhere('vence_en', '>', now()));
    }

    public function esBloqueo(): bool
    {
        return $this->tipo === TipoSancion::Bloqueo;
    }

    public function estaVigente(): bool
    {
        return $this->levantada_en === null && ($this->vence_en === null || $this->vence_en->isFuture());
    }

    public function estado(): string
    {
        return match (true) {
            $this->levantada_en !== null => 'Levantada',
            $this->estaVigente() => 'Vigente',
            default => 'Vencida',
        };
    }

    /**
     * «el 19 de diciembre de 2026 a las 14:30», en la zona horaria de la interfaz.
     */
    public function finTexto(): ?string
    {
        return $this->vence_en?->copy()->timezone(config('app.zona_visual'))
            ->translatedFormat('j \d\e F \d\e Y \a \l\a\s H:i');
    }
}
