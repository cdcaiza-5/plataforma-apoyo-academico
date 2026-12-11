<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\PlataformaException;
use App\Exceptions\PrerrequisitoInvalidoException;
use App\Http\Controllers\Controller;
use App\Http\Requests\MateriaRequest;
use App\Models\Materia;
use App\Models\Profesor;
use App\Services\CatalogoService;
use Illuminate\Http\Request;

class MateriaController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        return view('admin.materias.index', [
            'q' => $q,
            'materias' => Materia::buscar($q)->withCount(['profesores', 'recursos'])->orderBy('nombre')->paginate(15)->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('admin.materias.form', [
            'materia' => new Materia(),
            'opcionesMalla' => Materia::whereNotNull('semestre')->orderBy('semestre')->orderBy('nombre')->get(),
            'profesores' => Profesor::orderBy('nombre')->get(['id', 'nombre', 'activo']),
            'seleccionados' => old('profesores', []),
        ]);
    }

    public function store(MateriaRequest $request, CatalogoService $servicio)
    {
        try {
            $materia = $servicio->guardarMateria($request->user(), null, $request->datos(), $request->validated('profesores', []), $request->validated('prerrequisitos', []), $request->validated('habilita', []));
        } catch (PrerrequisitoInvalidoException $e) {
            return back()->withInput()->withErrors([$e->posteriores ? 'habilita' : 'prerrequisitos' => $e->getMessage()]);
        } catch (PlataformaException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.materias.index')->with('exito', "Materia «{$materia->nombre}» registrada.");
    }

    public function edit(Materia $materia)
    {
        return view('admin.materias.form', [
            'materia' => $materia,
            'opcionesMalla' => Materia::whereKeyNot($materia->id)->whereNotNull('semestre')->orderBy('semestre')->orderBy('nombre')->get(),
            'profesores' => Profesor::orderBy('nombre')->get(['id', 'nombre', 'activo']),
            'seleccionados' => old('profesores', $materia->profesores()->pluck('profesores.id')->all()),
        ]);
    }

    public function update(MateriaRequest $request, Materia $materia, CatalogoService $servicio)
    {
        try {
            $servicio->guardarMateria($request->user(), $materia, $request->datos(), $request->validated('profesores', []),
                $request->validated('prerrequisitos', $request->has('plan_enviado') ? [] : null),
                $request->validated('habilita', $request->has('plan_enviado') ? [] : null));
        } catch (PrerrequisitoInvalidoException $e) {
            return back()->withInput()->withErrors([$e->posteriores ? 'habilita' : 'prerrequisitos' => $e->getMessage()]);
        } catch (PlataformaException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.materias.index')->with('exito', "Materia «{$materia->nombre}» actualizada.");
    }

    public function cambiarEstado(Request $request, Materia $materia, CatalogoService $servicio)
    {
        $activo = ! $materia->activo;

        try {
            $servicio->cambiarEstado($request->user(), $materia, $activo);
        } catch (PlataformaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', $activo
            ? "«{$materia->nombre}» vuelve a aceptar publicaciones."
            : "«{$materia->nombre}» fue desactivada. Sus reseñas y recursos se conservan.");
    }
}
