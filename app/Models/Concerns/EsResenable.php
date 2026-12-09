<?php

namespace App\Models\Concerns;

use App\Models\Resena;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Comportamiento común de los elementos que reciben reseñas: Profesor y Materia.
 */
trait EsResenable
{
    public function resenas(): HasMany
    {
        return $this->hasMany(Resena::class);
    }

    /**
     * Búsqueda por coincidencia de nombre, sin distinguir mayúsculas ni tildes (RF-04).
     */
    public function scopeBuscar(Builder $consulta, ?string $texto): Builder
    {
        $texto = trim((string) $texto);

        if ($texto === '') {
            return $consulta;
        }

        // % y _ escritos por el usuario se buscan como texto, no como comodines.
        $patron = '%'.addcslashes($texto, '\\%_').'%';

        return $consulta->whereRaw('unaccent(nombre) ILIKE unaccent(?)', [$patron]);
    }

    public function scopeActivos(Builder $consulta): Builder
    {
        return $consulta->where('activo', true);
    }

    /**
     * Recalcula el promedio con las reseñas vigentes (RF-07). Se llama dentro de
     * la transacción que creó, editó o eliminó la reseña, con esta fila bloqueada.
     */
    public function recalcularPromedio(): void
    {
        // resenas() ya excluye las eliminadas (SoftDeletes).
        $datos = $this->resenas()->toBase()
            ->selectRaw('count(*) as total, avg(calificacion) as promedio')
            ->first();

        $this->total_resenas = (int) $datos->total;
        $this->promedio = $datos->total > 0 ? round((float) $datos->promedio, 2) : null;
        $this->save();
    }

    public function tieneCalificaciones(): bool
    {
        return $this->total_resenas > 0 && $this->promedio !== null;
    }

    /**
     * Promedio con un decimal, o "Sin calificaciones" (RF-07).
     */
    public function promedioTexto(): string
    {
        return $this->tieneCalificaciones()
            ? number_format((float) $this->promedio, 1)
            : 'Sin calificaciones';
    }

    /**
     * Canal público de WebSocket de la ficha, p. ej. "profesor.3".
     */
    public function canal(): string
    {
        return static::TIPO.'.'.$this->getKey();
    }

    public function tipo(): string
    {
        return static::TIPO;
    }

    public function urlFicha(): string
    {
        return route(static::TIPO === 'profesor' ? 'profesores.show' : 'materias.show', $this);
    }
}
