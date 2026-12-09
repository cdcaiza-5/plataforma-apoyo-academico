<?php

namespace App\Models;

use App\Enums\DecisionReporte;
use App\Enums\EstadoReporte;
use App\Enums\MotivoReporte;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    public function resolutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resuelto_por');
    }

    public function tipoContenido(): string
    {
        return $this->resena_id ? 'reseña' : 'comentario';
    }

    public function contenido(): Resena|Comentario|null
    {
        return $this->resena_id ? $this->resena : $this->comentario;
    }

    public function estaPendiente(): bool
    {
        return $this->estado === EstadoReporte::Pendiente;
    }
}
