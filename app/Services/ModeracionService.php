<?php

namespace App\Services;

use App\Enums\DecisionReporte;
use App\Enums\EstadoReporte;
use App\Exceptions\AccionNoPermitidaException;
use App\Exceptions\ContenidoNoDisponibleException;
use App\Exceptions\ReporteYaResueltoException;
use App\Models\Comentario;
use App\Models\Materia;
use App\Models\Mensaje;
use App\Models\Profesor;
use App\Models\Reporte;
use App\Models\Resena;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Revisión de reportes, sanciones de cuentas y retiro de contenido público.
 */
class ModeracionService
{
    public function __construct(private ResenaService $resenas) {}

    /**
     * Resuelve un reporte. La decisión se aplica al contenido, así que también
     * se cierran los demás reportes pendientes sobre ese mismo contenido.
     *
     * @return int reportes cerrados
     */
    public function resolver(User $admin, Reporte $reporte, DecisionReporte $decision, ?string $advertencia = null): int
    {
        $this->exigirAdministrador($admin);

        $objetivoAfectado = null;
        $resenaAfectada = null;

        $cerrados = DB::transaction(function () use ($admin, $reporte, $decision, $advertencia, &$objetivoAfectado, &$resenaAfectada) {
            // 1. Bloquear el contenido (en el orden global) antes que los reportes:
            //    dos administradores sobre el mismo contenido quedan en fila.
            $contenido = $this->bloquearContenido($reporte);

            // 2. Releer el reporte ya con el contenido bloqueado.
            $reporte = Reporte::lockForUpdate()->findOrFail($reporte->id);

            if (! $reporte->estaPendiente()) {
                Log::channel('moderacion')->warning('Resolución rechazada: reporte ya resuelto', [
                    'reporte' => $reporte->id,
                    'administrador' => $admin->id,
                ]);

                throw new ReporteYaResueltoException();
            }

            if (in_array($decision, [DecisionReporte::Advertido, DecisionReporte::Bloqueado], true)) {
                $this->sancionar($contenido, $decision, $advertencia);
            }

            if ($decision === DecisionReporte::Retirado && $contenido instanceof Mensaje) {
                throw new AccionNoPermitidaException('Puedes advertir, bloquear o ignorar el reporte de un mensaje');
            }

            if ($decision === DecisionReporte::Retirado && ! $contenido->trashed()) {
                $objetivoAfectado = $this->ocultar($contenido);
                $resenaAfectada = $contenido instanceof Resena ? $contenido : null;
            }

            return $this->cerrarReportes($contenido, $admin, $decision);
        });

        Log::channel('moderacion')->info('Reporte resuelto', [
            'reporte' => $reporte->id,
            'decision' => $decision->value,
            'reportes_cerrados' => $cerrados,
            'administrador' => $admin->id,
        ]);

        if ($objetivoAfectado !== null) {
            $this->resenas->difundirPromedio($objetivoAfectado);
        }
        if ($resenaAfectada) {
            $this->resenas->difundirPromedioDocente($resenaAfectada);
        }

        return $cerrados;
    }

    /**
     * Retiro directo de una reseña desde su tarjeta.
     */
    public function retirarResena(User $admin, Resena $resena): void
    {
        $this->exigirAdministrador($admin);

        $objetivo = DB::transaction(function () use ($admin, $resena) {
            $objetivo = $this->resenas->ocultar($resena, porModeracion: true);
            $this->cerrarReportes($resena, $admin, DecisionReporte::Retirado);

            return $objetivo;
        });

        Log::channel('moderacion')->info('Reseña retirada por moderación', [
            'resena' => $resena->id,
            'autor' => $resena->user_id,
            'administrador' => $admin->id,
        ]);

        $this->resenas->difundirPromedio($objetivo);
        $this->resenas->difundirPromedioDocente($resena);
    }

    public function retirarComentario(User $admin, Comentario $comentario): void
    {
        $this->exigirAdministrador($admin);

        DB::transaction(function () use ($admin, $comentario) {
            $bloqueado = Comentario::lockForUpdate()->find($comentario->id);

            if ($bloqueado === null) {
                throw new ContenidoNoDisponibleException('El comentario');
            }

            $this->ocultar($bloqueado);
            $this->cerrarReportes($bloqueado, $admin, DecisionReporte::Retirado);
        });

        Log::channel('moderacion')->info('Comentario retirado por moderación', [
            'comentario' => $comentario->id,
            'autor' => $comentario->user_id,
            'administrador' => $admin->id,
        ]);
    }

    private function bloquearContenido(Reporte $reporte): Resena|Comentario|Mensaje
    {
        if ($reporte->resena_id) {
            $resena = Resena::withTrashed()->findOrFail($reporte->resena_id);
            $this->resenas->bloquearObjetivos($resena);

            return Resena::withTrashed()->lockForUpdate()->findOrFail($resena->id);
        }

        if ($reporte->mensaje_id) {
            return Mensaje::lockForUpdate()->findOrFail($reporte->mensaje_id);
        }

        return Comentario::withTrashed()->lockForUpdate()->findOrFail($reporte->comentario_id);
    }

    private function ocultar(Resena|Comentario $contenido): Profesor|Materia|null
    {
        if ($contenido instanceof Resena) {
            return $this->resenas->ocultar($contenido, porModeracion: true);
        }

        $contenido->retirado_por_moderacion = true;
        $contenido->save();
        $contenido->delete();

        return null;
    }

    private function sancionar(Resena|Comentario|Mensaje $contenido, DecisionReporte $decision, ?string $advertencia): void
    {
        $autor = User::lockForUpdate()->findOrFail($contenido instanceof Mensaje ? $contenido->autor_id : $contenido->user_id);

        if ($autor->esAdministrador() || $autor->bloqueado_en !== null) {
            throw new AccionNoPermitidaException('Esta cuenta no admite sanciones');
        }

        if ($decision === DecisionReporte::Advertido) {
            if ($autor->advertido_en !== null || blank($advertencia)) {
                throw new AccionNoPermitidaException('La cuenta ya tiene una advertencia o falta el mensaje');
            }

            $autor->advertencia_moderacion = trim($advertencia);
            $autor->advertido_en = now();
        } else {
            if ($autor->advertido_en === null) {
                throw new AccionNoPermitidaException('Debes enviar una advertencia antes de bloquear la cuenta');
            }

            $autor->bloqueado_en = now();
        }

        $autor->save();
    }

    private function cerrarReportes(Resena|Comentario|Mensaje $contenido, User $admin, DecisionReporte $decision): int
    {
        $columna = match (true) {
            $contenido instanceof Resena => 'resena_id',
            $contenido instanceof Comentario => 'comentario_id',
            default => 'mensaje_id',
        };

        return Reporte::where($columna, $contenido->id)
            ->where('estado', EstadoReporte::Pendiente)
            ->update([
                'estado' => EstadoReporte::Resuelto,
                'decision' => $decision,
                'resuelto_por' => $admin->id,
                'resuelto_en' => now(),
                'updated_at' => now(),
            ]);
    }

    private function exigirAdministrador(User $usuario): void
    {
        if (! $usuario->esAdministrador()) {
            Log::channel('moderacion')->warning('Acción de moderación rechazada: no es administrador', ['usuario' => $usuario->id]);

            throw new AccionNoPermitidaException('Solo un administrador puede moderar contenido');
        }
    }
}
