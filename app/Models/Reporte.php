<?php

namespace App\Models;

use App\Enums\DecisionReporte;
use App\Enums\EstadoReporte;
use App\Enums\MotivoReporte;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reporte extends Model
{
    protected $fillable = [
        'motivo',
        'detalle',
    ];

    protected function casts(): array
    {
        return [
            'motivo' => MotivoReporte::class,
            'estado' => EstadoReporte::class,
            'decision' => DecisionReporte::class,
            'resuelto_en' => 'datetime',
            'oculta_mensaje' => 'boolean',
        ];
    }

    public function reportante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Incluye contenido ya retirado: el reporte conserva su historia.
     */
    public function resena(): BelongsTo
    {
        return $this->belongsTo(Resena::class)->withTrashed();
    }

    public function comentario(): BelongsTo
    {
        return $this->belongsTo(Comentario::class)->withTrashed();
    }

    public function mensaje(): BelongsTo
    {
        return $this->belongsTo(Mensaje::class);
    }

    public function columnaContenido(): string
    {
        return match (true) {
            $this->resena_id !== null => 'resena_id',
            $this->comentario_id !== null => 'comentario_id',
            default => 'mensaje_id',
        };
    }

    public function resolutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resuelto_por');
    }

    /**
     * Sanción aplicada al autor al resolver este reporte, si la hubo.
     */
    public function sancion(): HasOne
    {
        return $this->hasOne(Sancion::class);
    }

    public function tipoContenido(): string
    {
        return match ($this->columnaContenido()) {
            'resena_id' => 'reseña',
            'comentario_id' => 'comentario',
            'mensaje_id' => 'mensaje',
        };
    }

    public function contenido(): Resena|Comentario|Mensaje|null
    {
        return $this->{substr($this->columnaContenido(), 0, -3)};
    }

    public function estaPendiente(): bool
    {
        return $this->estado === EstadoReporte::Pendiente;
    }
}
