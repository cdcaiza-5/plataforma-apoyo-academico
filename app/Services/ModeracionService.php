<?php

namespace App\Services;

use App\Enums\DecisionReporte;
use App\Enums\DuracionBloqueo;
use App\Enums\EstadoReporte;
use App\Enums\TipoSancion;
use App\Exceptions\AccionNoPermitidaException;
use App\Exceptions\ContenidoNoDisponibleException;
use App\Exceptions\ReporteYaResueltoException;
use App\Exceptions\SancionNoVigenteException;
use App\Models\Comentario;
use App\Models\Materia;
use App\Models\Mensaje;
use App\Models\Profesor;
use App\Models\Reporte;
use App\Models\Resena;
use App\Models\Sancion;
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
     * Resuelve un reporte. La decisión sobre el contenido (conservar o retirar)
     * se aplica a todo el contenido, así que también cierra los demás reportes
     * pendientes sobre él. Con $sancion, además advierte o bloquea al autor:
     * administración decide la gravedad, no hace falta una advertencia previa.
     *
     * @return int reportes cerrados
     */
    public function resolver(
        User $admin,
        Reporte $reporte,
        DecisionReporte $decision,
        ?TipoSancion $sancion = null,
        ?string $motivo = null,
        ?DuracionBloqueo $duracion = null,
    ): int {
        $this->exigirAdministrador($admin);

        $objetivoAfectado = null;
        $resenaAfectada = null;
        $sancionAplicada = null;

        $cerrados = DB::transaction(function () use ($admin, $reporte, $decision, $sancion, $motivo, $duracion, &$objetivoAfectado, &$resenaAfectada, &$sancionAplicada) {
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

            if ($decision === DecisionReporte::Retirado && $contenido instanceof Mensaje) {
                throw new AccionNoPermitidaException('Los mensajes privados no se retiran: conserva el mensaje y, si hace falta, sanciona al autor');
            }

            if ($sancion !== null) {
                $sancionAplicada = $this->sancionar($admin, $reporte, $contenido, $sancion, $motivo, $duracion);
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
            'sancion' => $sancionAplicada?->id,
            'reportes_cerrados' => $cerrados,
            'administrador' => $admin->id,
        ]);

        if ($sancionAplicada !== null) {
            Log::channel('moderacion')->info('Sanción aplicada', [
                'sancion' => $sancionAplicada->id,
                'cuenta' => $sancionAplicada->user_id,
                'tipo' => $sancionAplicada->tipo->value,
                'vence_en' => $sancionAplicada->vence_en?->toIso8601String(),
                'reporte' => $reporte->id,
                'administrador' => $admin->id,
            ]);
        }

        if ($objetivoAfectado !== null) {
            $this->resenas->difundirPromedio($objetivoAfectado);
        }
        if ($resenaAfectada) {
            $this->resenas->difundirPromedioDocente($resenaAfectada);
        }

        return $cerrados;
    }

    /**
     * Levanta las sanciones vigentes de un tipo, para corregir un error.
     * Desbloquear no quita la advertencia: cada una se levanta por separado.
     *
     * @return int sanciones levantadas
     */
    public function levantar(User $admin, User $cuenta, TipoSancion $tipo): int
    {
        $this->exigirAdministrador($admin);

        $levantadas = DB::transaction(function () use ($admin, $cuenta, $tipo) {
            // Mismo cerrojo que sancionar() y que el envío de mensajes.
            User::lockForUpdate()->findOrFail($cuenta->id);

            $levantadas = Sancion::where('user_id', $cuenta->id)->where('tipo', $tipo)->vigentes()
                ->update(['levantada_en' => now(), 'levantada_por' => $admin->id]);

            if ($levantadas === 0) {
                Log::channel('moderacion')->warning('Levantamiento rechazado: sin sanción vigente', [
                    'cuenta' => $cuenta->id,
                    'tipo' => $tipo->value,
                    'administrador' => $admin->id,
                ]);

                throw new SancionNoVigenteException($tipo);
            }

            return $levantadas;
        });

        Log::channel('moderacion')->info('Sanción levantada', [
            'cuenta' => $cuenta->id,
            'tipo' => $tipo->value,
            'sanciones' => $levantadas,
            'administrador' => $admin->id,
        ]);

        return $levantadas;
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

    private function sancionar(
        User $admin,
        Reporte $reporte,
        Resena|Comentario|Mensaje $contenido,
        TipoSancion $tipo,
        ?string $motivo,
        ?DuracionBloqueo $duracion,
    ): Sancion {
        $autor = User::lockForUpdate()->findOrFail($contenido instanceof Mensaje ? $contenido->autor_id : $contenido->user_id);

        if ($autor->esAdministrador()) {
            Log::channel('moderacion')->warning('Sanción rechazada: cuenta de administración', [
                'reporte' => $reporte->id,
                'cuenta' => $autor->id,
                'administrador' => $admin->id,
            ]);

            throw new AccionNoPermitidaException('Las cuentas de administración no admiten sanciones');
        }

        $motivo = trim((string) $motivo);
        if ($motivo === '') {
            throw new AccionNoPermitidaException('Escribe el motivo de la sanción: el autor lo verá en su cuenta');
        }

        if ($tipo === TipoSancion::Bloqueo && $duracion === null) {
            throw new AccionNoPermitidaException('Elige cuánto dura el bloqueo');
        }

        $ahora = now();
        $sancion = new Sancion([
            'tipo' => $tipo,
            'motivo' => $motivo,
            'vence_en' => $tipo === TipoSancion::Advertencia
                ? $ahora->copy()->addDays(Sancion::DIAS_ADVERTENCIA)
                : $duracion->venceEn($ahora),
        ]);
        $sancion->forceFill([
            'user_id' => $autor->id,
            'impuesta_por' => $admin->id,
            'reporte_id' => $reporte->id,
        ])->save();

        return $sancion;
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
