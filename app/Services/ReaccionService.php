<?php

namespace App\Services;

use App\Enums\TipoReaccion;
use App\Events\ReaccionesActualizadas;
use App\Exceptions\ContenidoNoDisponibleException;
use App\Models\Reaccion;
use App\Models\Resena;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Reacciones con emoji (RF-09): una reacción activa por usuario y reseña.
 */
class ReaccionService
{
    public function __construct(private DifusionService $difusion) {}

    /**
     * Registra, cambia o retira (si se repite el mismo emoji) la reacción.
     *
     * @return array{conteos: array<string, int>, mia: ?string}
     */
    public function reaccionar(User $usuario, Resena $resena, TipoReaccion $tipo): array
    {
        $mia = DB::transaction(function () use ($usuario, $resena, $tipo) {
            // Dos clics simultáneos del mismo usuario se procesan uno tras otro.
            $resena = $this->bloquearResena($resena);

            $actual = Reaccion::where('resena_id', $resena->id)->where('user_id', $usuario->id)->first();

            if ($actual !== null && $actual->tipo === $tipo) {
                $actual->delete();

                return null;
            }

            if ($actual !== null) {
                $actual->update(['tipo' => $tipo]);

                return $tipo;
            }

            $reaccion = new Reaccion(['tipo' => $tipo]);
            $reaccion->resena()->associate($resena);
            $reaccion->usuario()->associate($usuario);
            $reaccion->save();

            return $tipo;
        });

        return $this->resultado($resena, $mia);
    }

    /**
     * @return array{conteos: array<string, int>, mia: null}
     */
    public function retirar(User $usuario, Resena $resena): array
    {
        DB::transaction(function () use ($usuario, $resena) {
            $resena = $this->bloquearResena($resena);

            Reaccion::where('resena_id', $resena->id)->where('user_id', $usuario->id)->delete();
        });

        return $this->resultado($resena, null);
    }

    /**
     * @return array<string, int>
     */
    public function conteos(Resena $resena): array
    {
        $totales = Reaccion::where('resena_id', $resena->id)
            ->selectRaw('tipo, count(*) as total')
            ->groupBy('tipo')
            ->pluck('total', 'tipo');

        $conteo = TipoReaccion::conteoVacio();

        foreach ($totales as $tipo => $total) {
            $conteo[$tipo instanceof TipoReaccion ? $tipo->value : $tipo] = (int) $total;
        }

        return $conteo;
    }

    private function bloquearResena(Resena $resena): Resena
    {
        $bloqueada = Resena::lockForUpdate()->find($resena->id);

        if ($bloqueada === null) {
            throw new ContenidoNoDisponibleException('La reseña');
        }

        return $bloqueada;
    }

    /**
     * @return array{conteos: array<string, int>, mia: ?string}
     */
    private function resultado(Resena $resena, ?TipoReaccion $mia): array
    {
        $conteos = $this->conteos($resena);

        foreach ($resena->canales() as $canal) {
            $this->difusion->difundir(new ReaccionesActualizadas($canal, $resena->id, $conteos));
        }

        return ['conteos' => $conteos, 'mia' => $mia?->value];
    }
}
