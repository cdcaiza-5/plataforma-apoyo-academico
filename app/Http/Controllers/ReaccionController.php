<?php

namespace App\Http\Controllers;

use App\Enums\TipoReaccion;
use App\Exceptions\PlataformaException;
use App\Http\Requests\ReaccionRequest;
use App\Models\Resena;
use App\Services\ReaccionService;

class ReaccionController extends Controller
{
    /**
     * Responde JSON al JavaScript de la página, o redirige si no hay JavaScript.
     */
    public function store(ReaccionRequest $request, Resena $resena, ReaccionService $servicio)
    {
        try {
            $resultado = $servicio->reaccionar($request->user(), $resena, TipoReaccion::from($request->validated('tipo')));
        } catch (PlataformaException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], $e->estadoHttp())
                : back()->with('error', $e->getMessage());
        }

        return $request->expectsJson()
            ? response()->json($resultado)
            : redirect()->to(url()->previous().'#resena-'.$resena->id);
    }
}
