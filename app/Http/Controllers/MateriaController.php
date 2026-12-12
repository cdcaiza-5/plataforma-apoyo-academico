<?php

namespace App\Http\Controllers;

use App\Enums\OrdenResenas;
use App\Models\Materia;
use App\Services\ConsultaService;
use Illuminate\Http\Request;

class MateriaController extends Controller
{
    public function index(Request $request)
    {
        return $this->catalogo($request, false);
    }

    public function semestres(Request $request)
    {
        return $this->catalogo($request, true);
    }

    private function catalogo(Request $request, bool $porSemestre)
    {
        $q = trim($request->string('q')->toString());
        $semestre = $request->integer('semestre');
        $semestre = $semestre >= 1 && $semestre <= 8 ? $semestre : null;
        $consulta = Materia::query()->withCount('recursos');
        if ($q !== '') {
            $patron = '%'.addcslashes($q, '\\%_').'%';
            $consulta->where(fn ($filtro) => $filtro->buscar($q)->orWhereRaw('codigo ILIKE ?', [$patron]));
        }
        if ($semestre !== null) {
            $consulta->where('semestre', $semestre);
        }
        $consulta->orderBy('nombre');

        return view('materias.index', [
            'q' => $q,
            'semestreSeleccionado' => $semestre,
            'porSemestre' => $porSemestre,
            'materias' => $porSemestre ? $consulta->get() : $consulta->paginate(12)->withQueryString(),
        ]);
    }

    public function show(Request $request, Materia $materia, ConsultaService $consultas)
    {
        $pestana = $request->query('pestana') === 'recursos' ? 'recursos' : 'resenas';
        $orden = OrdenResenas::desde($request->query('orden'));
        $docente = $request->integer('profesor') ?: null;
        $materia->load(['profesores:id,nombre,activo', 'prerrequisitos', 'habilita.prerrequisitos'])->loadCount('recursos');

        return view('materias.show', [
            'materia' => $materia,
            'pestana' => $pestana,
            'orden' => $orden,
            'docente' => $docente,
            'resenas' => $pestana === 'resenas' ? $consultas->resenas($materia, $orden, filtro: $docente, conPresencia: $request->user() !== null) : null,
            'recursos' => $pestana === 'recursos' ? $consultas->recursos($materia) : null,
            'distribucion' => $consultas->distribucion($materia),
            'favoritas' => $consultas->idsFavoritos($request->user(), 'resena'),
            'recursosFavoritos' => $consultas->idsFavoritos($request->user(), 'recurso'),
        ]);
    }
}
