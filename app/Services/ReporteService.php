<?php

namespace App\Services;

use App\Enums\EstadoReporte;
use App\Enums\MotivoReporte;
use App\Exceptions\AccionNoPermitidaException;
use App\Exceptions\ContenidoNoDisponibleException;
use App\Exceptions\ReporteDuplicadoException;
use App\Models\Comentario;
use App\Models\Mensaje;
use App\Models\Reporte;
use App\Models\Resena;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Los usuarios reportan reseñas, comentarios y mensajes que recibieron.
 */
class ReporteService
{
    public const TIPOS = ['resena', 'comentario', 'mensaje'];

    public function reportar(User $usuario, string $tipo, int $id, MotivoReporte $motivo, ?string $detalle = null): Reporte
    {
        $contenido = match ($tipo) {
            'resena' => Resena::find($id),
            'comentario' => Comentario::find($id),
            'mensaje' => Mensaje::with('conversacion')->find($id),
            default => null,
        };

        if ($contenido === null || ($contenido instanceof Mensaje && ! $contenido->conversacion->incluye($usuario))) {
            throw new ContenidoNoDisponibleException(match ($tipo) {
                'comentario' => 'El comentario',
                'mensaje' => 'El mensaje',
                default => 'La reseña',
            });
        }

        if ($contenido instanceof Mensaje ? $contenido->autor_id === $usuario->id : $contenido->esDe($usuario)) {
            throw new AccionNoPermitidaException('No puedes reportar tu propio contenido');
        }

        $reporte = new Reporte([
            'motivo' => $motivo,
            'detalle' => filled($detalle) ? trim($detalle) : null,
        ]);
        $reporte->reportante()->associate($usuario);
        $reporte->setAttribute($tipo.'_id', $contenido->id);
        $reporte->estado = EstadoReporte::Pendiente;

        // El índice único (usuario + contenido) decide los duplicados, incluso
        // con dos envíos simultáneos. La transacción propia hace que el rechazo
        // revierta solo esta inserción (savepoint si ya hay una abierta).
        try {
            DB::transaction(fn () => $reporte->save());
        } catch (UniqueConstraintViolationException) {
            throw new ReporteDuplicadoException();
        }

        Log::channel('moderacion')->info('Contenido reportado', [
            'reporte' => $reporte->id,
            $tipo => $contenido->id,
            'usuario' => $usuario->id,
            'motivo' => $motivo->value,
        ]);

        return $reporte;
    }
}
