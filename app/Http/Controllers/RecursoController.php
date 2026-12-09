<?php

namespace App\Http\Controllers;

use App\Exceptions\PlataformaException;
use App\Http\Requests\RecursoRequest;
use App\Models\Materia;
use App\Models\Recurso;
use App\Services\ConsultaService;
use App\Services\RecursoService;
use Illuminate\Http\Request;

class RecursoController extends Controller
{
    public function create(Request $request)
    {
        return view('recursos.create', [
            'materias' => Materia::activos()->orderBy('nombre')->get(['id', 'nombre', 'codigo']),
            'preseleccion' => (int) old('materia_id', $request->query('materia')),
        ]);
    }

    public function store(RecursoRequest $request, RecursoService $servicio)
    {
        try {
            $recurso = $servicio->publicar(
                $request->user(),
                (int) $request->validated('materia_id'),
                $request->validated('titulo'),
                $request->validated('descripcion'),
                $request->file('archivos', []),
            );
        } catch (PlataformaException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('recursos.show', $recurso)->with('exito', 'Tu recurso fue publicado.');
    }

    public function show(Request $request, Recurso $recurso, ConsultaService $consultas)
    {
        return view('recursos.show', [
            'recurso' => $recurso->load(['autor:id,name', 'materia', 'archivos']),
            'esFavorito' => in_array($recurso->id, $consultas->idsFavoritos($request->user(), 'recurso'), true),
        ]);
    }

    public function destroy(Request $request, Recurso $recurso, RecursoService $servicio)
    {
        $materia = $recurso->materia;

        try {
            $servicio->eliminar($request->user(), $recurso);
        } catch (PlataformaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('materias.show', [$materia, 'pestana' => 'recursos'])
            ->with('exito', 'El recurso fue eliminado.');
    }
}
