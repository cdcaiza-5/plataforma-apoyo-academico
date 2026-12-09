<?php

namespace App\Services;

use App\Exceptions\AccionNoPermitidaException;
use App\Exceptions\ContenidoNoDisponibleException;
use App\Models\Favorito;
use App\Models\Recurso;
use App\Models\Resena;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Publicaciones favoritas (RF-15).
 */
class FavoritoService
{
    public const TIPOS = ['resena', 'recurso'];

    /**
     * Guarda o quita el elemento. Devuelve true si quedó guardado.
     */
    public function alternar(User $usuario, string $tipo, int $id): bool
    {
        $columna = $this->columna($tipo, $id);

        $favorito = Favorito::where('user_id', $usuario->id)->where($columna, $id)->first();

        if ($favorito !== null) {
            $favorito->delete();

            return false;
        }

        $favorito = new Favorito([$columna => $id]);
        $favorito->usuario()->associate($usuario);

        try {
            DB::transaction(fn () => $favorito->save());
        } catch (UniqueConstraintViolationException) {
            // Doble clic simultáneo: el índice único ya impidió el duplicado.
        }

        return true;
    }

    public function quitar(User $usuario, Favorito $favorito): void
    {
        if ($favorito->user_id !== $usuario->id) {
            throw new AccionNoPermitidaException('Ese favorito pertenece a otra cuenta');
        }

        $favorito->delete();
    }

    private function columna(string $tipo, int $id): string
    {
        $existe = match ($tipo) {
            'resena' => Resena::whereKey($id)->exists(),
            'recurso' => Recurso::whereKey($id)->exists(),
            default => false,
        };

        if (! $existe) {
            throw new ContenidoNoDisponibleException($tipo === 'recurso' ? 'El recurso' : 'La reseña');
        }

        return $tipo.'_id';
    }
}
