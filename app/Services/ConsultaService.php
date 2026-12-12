<?php

namespace App\Services;

use App\Enums\OrdenResenas;
use App\Models\Materia;
use App\Models\Profesor;
use App\Models\Recurso;
use App\Models\Resena;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Pagination\LengthAwarePaginator as Paginador;
use Illuminate\Support\Collection;

/**
 * Consultas de solo lectura que comparten la web y la API.
 */
class ConsultaService
{
    public function __construct(private PresenciaService $presencia) {}

    /**
     * Reseñas vigentes de un profesor o materia, con todo lo que muestra la tarjeta.
     */
    public function resenas(Profesor|Materia $objetivo, OrdenResenas $orden, int $porPagina = 10, ?int $filtro = null, bool $conPresencia = false): LengthAwarePaginator
    {
        $consulta = $objetivo->resenas()->with([
            'autor:id,name',
            'archivos',
            'reacciones:id,resena_id,user_id,tipo',
            'comentarios' => fn (HasMany $comentarios) => $this->cargarAutoresDeComentarios($comentarios, $conPresencia),
            'profesor:id,nombre',
            'materia:id,nombre',
        ]);
        if ($filtro !== null) {
            $consulta->where($objetivo instanceof Profesor ? 'materia_id' : 'profesor_id', $filtro);
        }

        return $orden->aplicar($consulta)->paginate($porPagina)->withQueryString();
    }

    public function cargarAutoresDeComentarios(HasMany $comentarios, bool $conPresencia): void
    {
        $comentarios->with('autor:id,name');

        if ($conPresencia) {
            $comentarios->addSelect([
                'autor_en_linea' => $this->presencia->usuariosEnLinea()
                    ->whereColumn('users.id', 'comentarios.user_id')
                    ->where('comentarios.anonimo', false)
                    ->selectRaw('true'),
            ])->withCasts(['autor_en_linea' => 'boolean']);
        }
    }

    /**
     * Cuántas reseñas hay de cada número de estrellas (5 a 1).
     *
     * @return array<int, int>
     */
    public function distribucion(Profesor|Materia $objetivo): array
    {
        $totales = $objetivo->resenas()->toBase()
            ->selectRaw('calificacion, count(*) as total')
            ->groupBy('calificacion')
            ->pluck('total', 'calificacion');

        $distribucion = [];

        foreach ([5, 4, 3, 2, 1] as $estrellas) {
            $distribucion[$estrellas] = (int) ($totales[$estrellas] ?? 0);
        }

        return $distribucion;
    }

    public function recursos(Materia $materia, int $porPagina = 10): LengthAwarePaginator
    {
        return $materia->recursos()
            ->with(['autor:id,name', 'archivos'])
            ->latest()
            ->paginate($porPagina, ['*'], 'pagina_recursos')
            ->withQueryString();
    }

    /**
     * Ids de reseñas o recursos que el usuario guardó como favoritos.
     *
     * @return array<int, int>
     */
    public function idsFavoritos(?User $usuario, string $tipo): array
    {
        if ($usuario === null) {
            return [];
        }

        return $usuario->favoritos()->whereNotNull($tipo.'_id')->pluck($tipo.'_id')->all();
    }

    /**
     * Historial privado del estudiante (RF-17): reseñas, comentarios y recursos,
     * del más reciente al más antiguo. Incluye lo retirado por moderación.
     */
    public function historial(User $usuario, string $filtro, int $porPagina = 15, int $pagina = 1): LengthAwarePaginator
    {
        $elementos = new Collection();

        if (in_array($filtro, ['todo', 'resenas'], true)) {
            $usuario->resenas()
                ->withTrashed()
                ->where(fn ($q) => $q->whereNull('deleted_at')->orWhere('retirada_por_moderacion', true))
                ->with(['profesor:id,nombre', 'materia:id,nombre'])
                ->get()
                ->each(fn ($r) => $elementos->push(['tipo' => 'resena', 'fecha' => $r->created_at, 'modelo' => $r]));
        }

        if (in_array($filtro, ['todo', 'comentarios'], true)) {
            $usuario->comentarios()
                ->withTrashed()
                ->where(fn ($q) => $q->whereNull('deleted_at')->orWhere('retirado_por_moderacion', true))
                ->with(['resena' => fn ($q) => $q->withTrashed()->with(['profesor:id,nombre', 'materia:id,nombre'])])
                ->get()
                ->each(fn ($c) => $elementos->push(['tipo' => 'comentario', 'fecha' => $c->created_at, 'modelo' => $c]));
        }

        if (in_array($filtro, ['todo', 'recursos'], true)) {
            $usuario->recursos()
                ->with('materia:id,nombre')
                ->withCount('archivos')
                ->get()
                ->each(fn ($r) => $elementos->push(['tipo' => 'recurso', 'fecha' => $r->created_at, 'modelo' => $r]));
        }

        $ordenados = $elementos->sortByDesc(fn ($e) => $e['fecha']->getTimestamp())->values();

        return new Paginador(
            $ordenados->forPage($pagina, $porPagina)->values(),
            $ordenados->count(),
            $porPagina,
            $pagina,
            ['path' => request()->url(), 'query' => request()->query()],
        );
    }

    /**
     * @return array{profesores: int, materias: int, resenas: int, recursos: int}
     */
    public function totales(): array
    {
        return [
            'profesores' => Profesor::activos()->count(),
            'materias' => Materia::activos()->count(),
            'resenas' => Resena::count(),
            'recursos' => Recurso::count(),
        ];
    }
}
