<?php

namespace App\Services;

use App\Exceptions\AccionNoPermitidaException;
use App\Exceptions\NombreDuplicadoException;
use App\Models\Materia;
use App\Models\Profesor;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Administración de profesores y materias (RF-12).
 */
class CatalogoService
{
    /**
     * @param  array{nombre: string, departamento?: ?string, descripcion?: ?string}  $datos
     * @param  array<int, int>  $materiaIds
     */
    public function guardarProfesor(User $admin, ?Profesor $profesor, array $datos, array $materiaIds = []): Profesor
    {
        $this->exigirAdministrador($admin);

        $profesor ??= new Profesor();
        $this->exigirNombreUnico(Profesor::class, 'un profesor', $datos['nombre'], $profesor->id);

        $profesor = $this->guardar($profesor, $datos, 'un profesor', function (Profesor $p) use ($materiaIds) {
            $p->materias()->sync($materiaIds);
        });

        Log::channel('moderacion')->info($profesor->wasRecentlyCreated ? 'Profesor registrado' : 'Profesor actualizado', [
            'profesor' => $profesor->id,
            'administrador' => $admin->id,
        ]);

        return $profesor;
    }

    /**
     * @param  array{nombre: string, codigo?: ?string, descripcion?: ?string}  $datos
     * @param  array<int, int>  $profesorIds
     */
    public function guardarMateria(User $admin, ?Materia $materia, array $datos, array $profesorIds = [], ?array $requisitos = null, ?array $habilita = null): Materia
    {
        $this->exigirAdministrador($admin);

        $materia ??= new Materia();
        $this->exigirNombreUnico(Materia::class, 'una materia', $datos['nombre'], $materia->id);

        $materia = DB::transaction(function () use ($materia, $datos, $profesorIds, $requisitos, $habilita) {
            DB::statement('LOCK TABLE materia_prerrequisito IN SHARE ROW EXCLUSIVE MODE');

            return $this->guardar($materia, $datos, 'una materia', function (Materia $m) use ($profesorIds, $requisitos, $habilita) {
                $anteriores = $requisitos ?? $m->prerrequisitos()->pluck('materias.id')->all();
                $siguientes = $habilita ?? $m->habilita()->pluck('materias.id')->all();
                $this->validarSecuencia($m, $anteriores, true);
                $this->validarSecuencia($m, $siguientes, false);
                $m->profesores()->sync($profesorIds);
                $m->prerrequisitos()->sync($anteriores);
                $m->habilita()->sync($siguientes);
            });
        });

        Log::channel('moderacion')->info($materia->wasRecentlyCreated ? 'Materia registrada' : 'Materia actualizada', [
            'materia' => $materia->id,
            'administrador' => $admin->id,
        ]);

        return $materia;
    }

    private function validarSecuencia(Materia $materia, array $ids, bool $prerrequisitos): void
    {
        if ($ids === []) {
            return;
        }
        $operador = $prerrequisitos ? '<' : '>';
        if ($materia->semestre === null || Materia::whereKey($ids)->where('semestre', $operador, $materia->semestre)->count() !== count($ids)) {
            $campo = $prerrequisitos ? 'prerrequisitos' : 'habilita';
            $periodo = $prerrequisitos ? 'anteriores' : 'posteriores';

            throw ValidationException::withMessages([$campo => "Selecciona materias de semestres $periodo."]);
        }
    }

    /**
     * Activa o desactiva. Desactivar no borra nada: las reseñas históricas se conservan.
     */
    public function cambiarEstado(User $admin, Profesor|Materia $registro, bool $activo): void
    {
        $this->exigirAdministrador($admin);

        DB::transaction(function () use ($registro, $activo) {
            // Espera a que terminen las publicaciones en curso sobre este registro.
            $bloqueado = $registro::lockForUpdate()->findOrFail($registro->id);
            $bloqueado->activo = $activo;
            $bloqueado->save();
            $registro->activo = $activo;
        });

        Log::channel('moderacion')->info($activo ? 'Registro activado' : 'Registro desactivado', [
            $registro->tipo() => $registro->id,
            'administrador' => $admin->id,
        ]);
    }

    private function guardar(Profesor|Materia $registro, array $datos, string $catalogo, callable $relaciones): Profesor|Materia
    {
        $registro->fill([
            ...$datos,
            'nombre' => trim($datos['nombre']),
        ]);

        try {
            DB::transaction(function () use ($registro, $relaciones) {
                $registro->save();
                $relaciones($registro);
            });
        } catch (UniqueConstraintViolationException $e) {
            // Otro administrador guardó el mismo nombre al mismo tiempo: decide el índice único.
            if (str_contains($e->getMessage(), 'codigo')) {
                throw new NombreDuplicadoException('una materia con ese código o', $registro->nombre);
            }

            throw new NombreDuplicadoException($catalogo, $registro->nombre);
        }

        return $registro;
    }

    /**
     * @param  class-string<Profesor|Materia>  $modelo
     */
    private function exigirNombreUnico(string $modelo, string $catalogo, string $nombre, ?int $ignorarId): void
    {
        $existe = $modelo::whereRaw('lower(nombre) = ?', [mb_strtolower(trim($nombre))])
            ->when($ignorarId, fn ($q) => $q->whereKeyNot($ignorarId))
            ->exists();

        if ($existe) {
            throw new NombreDuplicadoException($catalogo, trim($nombre));
        }
    }

    private function exigirAdministrador(User $usuario): void
    {
        if (! $usuario->esAdministrador()) {
            throw new AccionNoPermitidaException('Solo un administrador puede gestionar el catálogo');
        }
    }
}
