<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\PlataformaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProfesorRequest;
use App\Models\Materia;
use App\Models\Profesor;
use App\Services\CatalogoService;
use Illuminate\Http\Request;

class ProfesorController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        return view('admin.profesores.index', [
            'q' => $q,
            'profesores' => Profesor::buscar($q)->withCount('materias')->orderBy('nombre')->paginate(15)->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('admin.profesores.form', [
            'profesor' => new Profesor(),
            'materias' => Materia::orderBy('nombre')->get(['id', 'nombre', 'codigo', 'activo']),
            'seleccionadas' => old('materias', []),
        ]);
    }

    public function store(ProfesorRequest $request, CatalogoService $servicio)
    {
        try {
            $profesor = $servicio->guardarProfesor($request->user(), null, $request->datos(), $request->validated('materias', []));
        } catch (PlataformaException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.profesores.index')->with('exito', "Profesor «{$profesor->nombre}» registrado.");
    }

    public function edit(Profesor $profesor)
    {
        return view('admin.profesores.form', [
            'profesor' => $profesor,
            'materias' => Materia::orderBy('nombre')->get(['id', 'nombre', 'codigo', 'activo']),
            'seleccionadas' => old('materias', $profesor->materias()->pluck('materias.id')->all()),
        ]);
    }

    public function update(ProfesorRequest $request, Profesor $profesor, CatalogoService $servicio)
    {
        try {
            $servicio->guardarProfesor($request->user(), $profesor, $request->datos(), $request->validated('materias', []));
        } catch (PlataformaException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.profesores.index')->with('exito', "Profesor «{$profesor->nombre}» actualizado.");
    }

    public function cambiarEstado(Request $request, Profesor $profesor, CatalogoService $servicio)
    {
        $activo = ! $profesor->activo;

        try {
            $servicio->cambiarEstado($request->user(), $profesor, $activo);
        } catch (PlataformaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', $activo
            ? "«{$profesor->nombre}» vuelve a aceptar reseñas."
            : "«{$profesor->nombre}» fue desactivado. Sus reseñas se conservan.");
    }
}
