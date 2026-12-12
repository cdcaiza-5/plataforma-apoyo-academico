<?php

namespace App\Http\Controllers;

use App\Exceptions\PlataformaException;
use App\Http\Requests\ComentarioRequest;
use App\Models\Comentario;
use App\Models\Resena;
use App\Services\ComentarioService;
use Illuminate\Http\Request;

class ComentarioController extends Controller
{
    public function store(ComentarioRequest $request, Resena $resena, ComentarioService $servicio)
    {
        try {
            $comentario = $servicio->comentar($request->user(), $resena, $request->validated('texto'), $request->boolean('anonimo'));
        } catch (PlataformaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->to(url()->previous().'#comentario-'.$comentario->id)
            ->with('exito', 'Comentario publicado.');
    }

    public function destroy(Request $request, Comentario $comentario, ComentarioService $servicio)
    {
        try {
            $servicio->eliminar($request->user(), $comentario);
        } catch (PlataformaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'El comentario fue eliminado.');
    }
}
