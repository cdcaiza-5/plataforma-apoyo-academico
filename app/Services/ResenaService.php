<?php

namespace App\Services;

use App\Events\CalificacionActualizada;
use App\Events\ResenaPublicada;
use App\Exceptions\AccionNoPermitidaException;
use App\Exceptions\CalificacionInvalidaException;
use App\Exceptions\ContenidoNoDisponibleException;
use App\Exceptions\DocenteNoAsignadoException;
use App\Exceptions\RegistroInactivoException;
use App\Exceptions\TextoVacioException;
use App\Models\Materia;
use App\Models\Profesor;
use App\Models\Resena;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Regla de negocio de las reseñas (RF-05, RF-06, RF-07, RF-14).
 *
 * Orden global de bloqueos en toda la aplicación, para evitar interbloqueos:
 * profesor/materia → reseña → comentario → reportes.
 */
class ResenaService
{
    public function __construct(
        private ArchivoService $archivos,
        private DifusionService $difusion,
    ) {}

    /**
     * @param  array<int, UploadedFile>  $adjuntos
     */
    public function publicar(
        User $autor,
        string $tipo,
        int $objetivoId,
        string $texto,
        int $calificacion,
        bool $anonima = false,
        array $adjuntos = [],
        ?int $profesorId = null,
    ): Resena {
        $texto = trim($texto);
        $this->validarContenido($texto, $calificacion);

        // Los archivos se escriben antes y fuera de la transacción: así el bloqueo dura poco.
        $guardados = $this->archivos->guardarTodos($adjuntos);

        try {
            [$resena, $objetivo, $profesor] = DB::transaction(function () use ($autor, $tipo, $objetivoId, $texto, $calificacion, $anonima, $guardados, $profesorId) {
                // AISLAMIENTO: bloquea la fila del profesor/materia y la vuelve a leer ya bloqueada
                $objetivo = $this->bloquearObjetivo($tipo, $objetivoId);

                if (! $objetivo->activo) {
                    Log::channel('publicaciones')->warning('Reseña rechazada: registro desactivado', [
                        'usuario' => $autor->id,
                        $tipo => $objetivo->id,
                    ]);

                    throw new RegistroInactivoException($objetivo);
                }

                $profesor = null;
                if ($profesorId !== null) {
                    $profesor = Profesor::lockForUpdate()->find($profesorId);
                    if (! ($objetivo instanceof Materia) || ! $profesor?->activo ||
                        ! $objetivo->profesores()->whereKey($profesorId)->exists()) {
                        Log::channel('publicaciones')->warning('Reseña rechazada: docente no asignado', [
                            'usuario' => $autor->id,
                            $tipo => $objetivo->id,
                            'profesor' => $profesorId,
                        ]);

                        throw new DocenteNoAsignadoException();
                    }
                }

                $resena = new Resena([
                    'texto' => $texto,
                    'calificacion' => $calificacion,
                    'anonima' => $anonima,
                ]);
                $resena->autor()->associate($autor);
                $resena->setAttribute($objetivo->tipo().'_id', $objetivo->id);
                if ($profesor) {
                    $resena->profesor()->associate($profesor);
                }
                $resena->save();

                foreach ($guardados as $datos) {
                    $resena->archivos()->create($datos);
                }

                // CONSISTENCIA: la reseña y el promedio cambian juntos o no cambia ninguno
                $objetivo->recalcularPromedio();

                $profesor?->recalcularPromedio();

                return [$resena, $objetivo, $profesor];
            });                                                          // COMMIT (durabilidad)
        } catch (Throwable $e) {
            // COMPENSACIÓN: el rollback deshizo las filas, pero el disco no es transaccional
            $this->archivos->eliminar(array_column($guardados, 'ruta'));

            throw $e;
        }

        // Después de confirmar: efectos externos
        Log::channel('publicaciones')->info('Reseña publicada', [
            'resena' => $resena->id,
            'usuario' => $autor->id,
            $objetivo->tipo() => $objetivo->id,
            'calificacion' => $calificacion,
            'anonima' => $anonima,
            'adjuntos' => count($guardados),
        ]);

        $this->difusion->difundir(new ResenaPublicada($objetivo->canal(), $resena->id, $resena->nombreAutorPublico(), $calificacion));
        $this->difundirPromedio($objetivo);
        if ($profesor) {
            $this->difusion->difundir(new ResenaPublicada($profesor->canal(), $resena->id, $resena->nombreAutorPublico(), $calificacion));
            $this->difundirPromedio($profesor);
        }

        return $resena;
    }

    public function editar(User $usuario, Resena $resena, string $texto, int $calificacion): Resena
    {
        $this->exigirAutor($usuario, $resena, 'editar');

        $texto = trim($texto);
        $this->validarContenido($texto, $calificacion);

        [$resena, $objetivo] = DB::transaction(function () use ($resena, $texto, $calificacion) {
            [$objetivo, $resena, $profesor] = $this->bloquear($resena);

            $resena->update(['texto' => $texto, 'calificacion' => $calificacion]);
            $objetivo->recalcularPromedio();
            $profesor?->recalcularPromedio();

            return [$resena, $objetivo];
        });

        Log::channel('publicaciones')->info('Reseña editada', [
            'resena' => $resena->id,
            'usuario' => $usuario->id,
            'calificacion' => $calificacion,
        ]);

        $this->difundirPromedio($objetivo);
        $this->difundirPromedioDocente($resena);

        return $resena;
    }

    /**
     * El autor elimina su reseña: deja de mostrarse y sale del promedio.
     */
    public function eliminar(User $usuario, Resena $resena): void
    {
        $this->exigirAutor($usuario, $resena, 'eliminar');

        $objetivo = $this->ocultar($resena, porModeracion: false);

        Log::channel('publicaciones')->info('Reseña eliminada por su autor', [
            'resena' => $resena->id,
            'usuario' => $usuario->id,
        ]);

        $this->difundirPromedio($objetivo);
        $this->difundirPromedioDocente($resena);
    }

    /**
     * Oculta la reseña (soft delete) y recalcula el promedio, en una transacción.
     * La usa también la moderación; si ya hay una transacción abierta, Laravel
     * crea un punto de guardado (savepoint) dentro de ella.
     */
    public function ocultar(Resena $resena, bool $porModeracion): Profesor|Materia
    {
        return DB::transaction(function () use ($resena, $porModeracion) {
            [$objetivo, $resena, $profesor] = $this->bloquear($resena);

            $resena->retirada_por_moderacion = $porModeracion;
            $resena->save();
            $resena->delete();

            $objetivo->recalcularPromedio();
            $profesor?->recalcularPromedio();

            return $objetivo;
        });
    }

    /**
     * Bloquea, en el orden global, el profesor/materia y la reseña.
     *
     * @return array{0: Profesor|Materia, 1: Resena, 2: ?Profesor}
     */
    public function bloquear(Resena $resena): array
    {
        [$objetivo, $profesor] = $this->bloquearObjetivos($resena);

        // Se vuelve a leer ya bloqueada: pudo cambiar o eliminarse mientras se esperaba.
        $bloqueada = Resena::lockForUpdate()->find($resena->id);

        if ($bloqueada === null) {
            throw new ContenidoNoDisponibleException('La reseña');
        }

        return [$objetivo, $bloqueada, $profesor];
    }

    public function bloquearObjetivos(Resena $resena): array
    {
        $objetivo = $this->bloquearObjetivo($resena->tipoObjetivo(), $resena->materia_id ?? $resena->profesor_id);
        $profesor = $resena->materia_id && $resena->profesor_id
            ? $this->bloquearObjetivo(Profesor::TIPO, $resena->profesor_id) : null;

        return [$objetivo, $profesor];
    }

    public function difundirPromedioDocente(Resena $resena): void
    {
        if ($resena->materia_id && $resena->profesor_id) {
            $this->difundirPromedio(Profesor::findOrFail($resena->profesor_id));
        }
    }

    public function bloquearObjetivo(string $tipo, int $id): Profesor|Materia
    {
        $modelo = match ($tipo) {
            Profesor::TIPO => Profesor::class,
            Materia::TIPO => Materia::class,
            default => throw new ContenidoNoDisponibleException('El elemento académico'),
        };

        $objetivo = $modelo::lockForUpdate()->find($id);

        if ($objetivo === null) {
            throw new ContenidoNoDisponibleException($tipo === Profesor::TIPO ? 'El profesor' : 'La materia');
        }

        return $objetivo;
    }

    public function difundirPromedio(Profesor|Materia $objetivo): void
    {
        $this->difusion->difundir(new CalificacionActualizada($objetivo->canal(), $objetivo->promedio, $objetivo->total_resenas));
    }

    private function validarContenido(string $texto, int $calificacion): void
    {
        if ($texto === '') {
            throw new TextoVacioException('El texto de la reseña');
        }

        if ($calificacion < 1 || $calificacion > 5) {
            throw new CalificacionInvalidaException($calificacion);
        }
    }

    private function exigirAutor(User $usuario, Resena $resena, string $accion): void
    {
        if (! $resena->esDe($usuario)) {
            Log::channel('publicaciones')->warning('Acción sobre reseña rechazada: no es el autor', [
                'accion' => $accion,
                'resena' => $resena->id,
                'usuario' => $usuario->id,
            ]);

            throw new AccionNoPermitidaException("Solo el autor puede {$accion} esta reseña");
        }
    }
}
