<?php

namespace App\Services;

use App\Events\RecursoPublicado;
use App\Exceptions\AccionNoPermitidaException;
use App\Exceptions\ContenidoNoDisponibleException;
use App\Exceptions\RecursoSinArchivoException;
use App\Exceptions\RegistroInactivoException;
use App\Exceptions\TextoVacioException;
use App\Models\Materia;
use App\Models\Recurso;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Recursos académicos por materia (RF-11).
 */
class RecursoService
{
    public function __construct(
        private ArchivoService $archivos,
        private DifusionService $difusion,
    ) {}

    /**
     * @param  array<int, UploadedFile>  $adjuntos
     */
    public function publicar(User $autor, int $materiaId, string $titulo, ?string $descripcion, array $adjuntos): Recurso
    {
        $titulo = trim($titulo);

        if ($titulo === '') {
            throw new TextoVacioException('El título');
        }

        if ($adjuntos === []) {
            throw new RecursoSinArchivoException();
        }

        $guardados = $this->archivos->guardarTodos($adjuntos);

        try {
            [$recurso, $materia] = DB::transaction(function () use ($autor, $materiaId, $titulo, $descripcion, $guardados) {
                // FOR SHARE: la materia no puede desactivarse mientras se publica en ella.
                $materia = Materia::sharedLock()->find($materiaId);

                if ($materia === null) {
                    throw new ContenidoNoDisponibleException('La materia');
                }

                if (! $materia->activo) {
                    Log::channel('publicaciones')->warning('Recurso rechazado: materia desactivada', [
                        'usuario' => $autor->id,
                        'materia' => $materia->id,
                    ]);

                    throw new RegistroInactivoException($materia);
                }

                $recurso = new Recurso([
                    'titulo' => $titulo,
                    'descripcion' => filled($descripcion) ? trim($descripcion) : null,
                ]);
                $recurso->autor()->associate($autor);
                $recurso->materia()->associate($materia);
                $recurso->save();

                foreach ($guardados as $datos) {
                    $recurso->archivos()->create($datos);
                }

                return [$recurso, $materia];
            });
        } catch (Throwable $e) {
            // COMPENSACIÓN: borra del disco lo que la transacción ya no referencia
            $this->archivos->eliminar(array_column($guardados, 'ruta'));

            throw $e;
        }

        Log::channel('publicaciones')->info('Recurso publicado', [
            'recurso' => $recurso->id,
            'materia' => $materia->id,
            'usuario' => $autor->id,
            'archivos' => count($guardados),
        ]);

        $this->difusion->difundir(new RecursoPublicado($materia->canal(), $recurso->id, $recurso->titulo));

        return $recurso;
    }

    public function eliminar(User $usuario, Recurso $recurso): void
    {
        if (! $recurso->esDe($usuario) && ! $usuario->esAdministrador()) {
            Log::channel('publicaciones')->warning('Eliminación de recurso rechazada: no es el autor', [
                'recurso' => $recurso->id,
                'usuario' => $usuario->id,
            ]);

            throw new AccionNoPermitidaException('Solo el autor puede eliminar este recurso');
        }

        $rutas = DB::transaction(function () use ($recurso) {
            $recurso = Recurso::lockForUpdate()->find($recurso->id);

            if ($recurso === null) {
                throw new ContenidoNoDisponibleException('El recurso');
            }

            $rutas = $recurso->archivos()->pluck('ruta')->all();

            // Las filas de archivos y favoritos se borran en cascada (claves foráneas).
            $recurso->delete();

            return $rutas;
        });

        // Después del commit: si la transacción se hubiera revertido, los archivos seguirían existiendo.
        $this->archivos->eliminar($rutas);

        Log::channel('publicaciones')->info('Recurso eliminado', [
            'recurso' => $recurso->id,
            'usuario' => $usuario->id,
            'por_administrador' => ! $recurso->esDe($usuario),
        ]);
    }
}
