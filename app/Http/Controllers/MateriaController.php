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
        $q = trim((string) $request->query('q'));

        return view('materias.index', [
            'q' => $q,
            'materias' => Materia::buscar($q)->withCount('recursos')
                ->orderByDesc('activo')->orderBy('nombre')->paginate(12)->withQueryString(),
        ]);
    }

    public function show(Request $request, Materia $materia, ConsultaService $consultas)
    {
        $pestana = $request->query('pestana') === 'recursos' ? 'recursos' : 'resenas';
        $orden = OrdenResenas::desde($request->query('orden'));
        $materia->load('profesores:id,nombre')->loadCount('recursos');

        return view('materias.show', [
            'materia' => $materia,
            'pestana' => $pestana,
            'orden' => $orden,
            'resenas' => $pestana === 'resenas' ? $consultas->resenas($materia, $orden) : null,
            'recursos' => $pestana === 'recursos' ? $consultas->recursos($materia) : null,
            'distribucion' => $consultas->distribucion($materia),
            'favoritas' => $consultas->idsFavoritos($request->user(), 'resena'),
            'recursosFavoritos' => $consultas->idsFavoritos($request->user(), 'recurso'),
        ]);
    }
}
