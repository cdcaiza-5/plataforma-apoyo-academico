<?php

namespace App\Services;

use App\Events\ComentarioPublicado;
use App\Exceptions\AccionNoPermitidaException;
use App\Exceptions\ContenidoNoDisponibleException;
use App\Exceptions\TextoVacioException;
use App\Models\Comentario;
use App\Models\Resena;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Comentarios en reseñas (RF-08). Sin respuestas anidadas.
 */
class ComentarioService
{
    public function __construct(private DifusionService $difusion) {}

    public function comentar(User $autor, Resena $resena, string $texto): Comentario
    {
        $texto = trim($texto);

        if ($texto === '') {
            throw new TextoVacioException('El comentario');
        }

        [$comentario, $resena] = DB::transaction(function () use ($autor, $resena, $texto) {
            // Bloqueo compartido (FOR SHARE): nadie puede eliminar la reseña mientras
            // se comenta, pero otros estudiantes sí pueden comentar a la vez.
            $resena = Resena::sharedLock()->find($resena->id);

            if ($resena === null) {
                throw new ContenidoNoDisponibleException('La reseña');
            }

            $comentario = new Comentario(['texto' => $texto]);
            $comentario->autor()->associate($autor);
            $comentario->resena()->associate($resena);
            $comentario->save();

            return [$comentario, $resena];
        });

        Log::channel('publicaciones')->info('Comentario publicado', [
            'comentario' => $comentario->id,
            'resena' => $resena->id,
            'usuario' => $autor->id,
        ]);

        $this->difusion->difundir(new ComentarioPublicado(
            $resena->objetivo()->canal(),
            $resena->id,
            $comentario->id,
            $autor->name,
            $comentario->texto,
        ));

        return $comentario;
    }

    /**
     * El autor retira su comentario. El administrador usa ModeracionService.
     */
    public function eliminar(User $usuario, Comentario $comentario): void
    {
        if (! $comentario->esDe($usuario)) {
            Log::channel('publicaciones')->warning('Eliminación de comentario rechazada: no es el autor', [
                'comentario' => $comentario->id,
                'usuario' => $usuario->id,
            ]);

            throw new AccionNoPermitidaException('Solo el autor puede eliminar este comentario');
        }

        $comentario->delete();

        Log::channel('publicaciones')->info('Comentario eliminado por su autor', [
            'comentario' => $comentario->id,
            'usuario' => $usuario->id,
        ]);
    }
}
