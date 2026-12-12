<?php

namespace App\Http\Controllers;

use App\Enums\OrdenResenas;
use App\Models\Profesor;
use App\Services\ConsultaService;
use Illuminate\Http\Request;

class ProfesorController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        return view('profesores.index', [
            'q' => $q,
            'profesores' => Profesor::buscar($q)->with('materias:id,nombre')
                ->orderByDesc('activo')->orderBy('nombre')->paginate(12)->withQueryString(),
        ]);
    }

    public function show(Request $request, Profesor $profesor, ConsultaService $consultas)
    {
        $orden = OrdenResenas::desde($request->query('orden'));
        $profesor->load('materias:id,nombre,codigo');
        $materiaFiltro = $request->integer('materia') ?: null;
        $materiasResenadas = \App\Models\Materia::whereHas('resenas', fn ($q) => $q->where('profesor_id', $profesor->id))
            ->orderBy('nombre')->get(['id', 'nombre']);

        return view('profesores.show', [
            'profesor' => $profesor,
            'orden' => $orden,
            'materiaFiltro' => $materiaFiltro,
            'materiasResenadas' => $materiasResenadas,
            'resenas' => $consultas->resenas($profesor, $orden, filtro: $materiaFiltro, conPresencia: $request->user() !== null),
            'distribucion' => $consultas->distribucion($profesor),
            'favoritas' => $consultas->idsFavoritos($request->user(), 'resena'),
        ]);
    }
}
