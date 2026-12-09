<?php

namespace App\Http\Controllers;

use App\Exceptions\PlataformaException;
use App\Http\Requests\FavoritoRequest;
use App\Models\Favorito;
use App\Services\FavoritoService;
use Illuminate\Http\Request;

class FavoritoController extends Controller
{
    public function alternar(FavoritoRequest $request, FavoritoService $servicio)
    {
        try {
            $guardado = $servicio->alternar($request->user(), $request->validated('tipo'), (int) $request->validated('id'));
        } catch (PlataformaException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], $e->estadoHttp())
                : back()->with('error', $e->getMessage());
        }

        $mensaje = $guardado ? 'Guardado en tus favoritos.' : 'Quitado de tus favoritos.';

        return $request->expectsJson()
            ? response()->json(['guardado' => $guardado, 'message' => $mensaje])
            : back()->with('exito', $mensaje);
    }

    public function destroy(Request $request, Favorito $favorito, FavoritoService $servicio)
    {
        try {
            $servicio->quitar($request->user(), $favorito);
        } catch (PlataformaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'Quitado de tus favoritos.');
    }
}
