<?php

namespace App\Http\Controllers;

use App\Exceptions\DocenteNoAsignadoException;
use App\Exceptions\PlataformaException;
use App\Http\Requests\ActualizarResenaRequest;
use App\Http\Requests\ResenaRequest;
use App\Models\Materia;
use App\Models\Profesor;
use App\Models\Resena;
use App\Services\ConsultaService;
use App\Services\ResenaService;
use Illuminate\Http\Request;

class ResenaController extends Controller
{
    public function show(Request $request, Resena $resena, ConsultaService $consultas)
    {
        $resena->load([
            'autor:id,name',
            'archivos',
            'reacciones',
            'comentarios' => fn ($comentarios) => $consultas->cargarAutoresDeComentarios($comentarios, $request->user() !== null),
        ]);
        $favoritas = $consultas->idsFavoritos($request->user(), 'resena');

        return view('resenas.show', compact('resena', 'favoritas'));
    }

    public function create(Request $request)
    {
        $preseleccion = match (true) {
            $request->filled('profesor') => 'profesor-'.(int) $request->query('profesor'),
            $request->filled('materia') => 'materia-'.(int) $request->query('materia'),
            default => null,
        };

        return view('resenas.create', [
            'profesores' => Profesor::activos()->orderBy('nombre')->get(['id', 'nombre', 'departamento']),
            'materias' => Materia::activos()->with(['profesores' => fn ($q) => $q->where('profesores.activo', true)])
                ->orderBy('nombre')->get(['id', 'nombre', 'codigo']),
            'preseleccion' => old('objetivo', $preseleccion),
        ]);
    }

    public function store(ResenaRequest $request, ResenaService $servicio)
    {
        try {
            $resena = $servicio->publicar(
                $request->user(),
                $request->validated('tipo'),
                (int) $request->validated('objetivo_id'),
                $request->validated('texto'),
                (int) $request->validated('calificacion'),
                $request->boolean('anonima'),
                $request->file('archivos', []),
                $request->integer('profesor_id') ?: null,
            );
        } catch (DocenteNoAsignadoException $e) {
            return back()->withInput()->withErrors(['profesor_id' => $e->getMessage()]);
        } catch (PlataformaException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect($resena->objetivo()->urlFicha().'#resena-'.$resena->id)
            ->with('exito', 'Tu reseña fue publicada.');
    }

    public function edit(Request $request, Resena $resena)
    {
        abort_unless($resena->esDe($request->user()), 403, 'Solo el autor puede editar esta reseña.');

        return view('resenas.edit', ['resena' => $resena->load(['profesor', 'materia'])]);
    }

    public function update(ActualizarResenaRequest $request, Resena $resena, ResenaService $servicio)
    {
        try {
            $servicio->editar($request->user(), $resena, $request->validated('texto', $resena->texto), (int) $request->validated('calificacion'));
        } catch (PlataformaException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect($resena->objetivo()->urlFicha().'#resena-'.$resena->id)
            ->with('exito', 'Los cambios de tu reseña se guardaron.');
    }

    public function destroy(Request $request, Resena $resena, ResenaService $servicio)
    {
        try {
            $servicio->eliminar($request->user(), $resena);
        } catch (PlataformaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'La reseña fue eliminada.');
    }
}
