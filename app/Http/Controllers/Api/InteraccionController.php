<?php

namespace App\Http\Controllers\Api;

use App\Enums\TipoReaccion;
use App\Exceptions\PlataformaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ComentarioRequest;
use App\Http\Requests\ReaccionRequest;
use App\Http\Resources\ComentarioResource;
use App\Models\Comentario;
use App\Models\Resena;
use App\Services\ComentarioService;
use App\Services\ReaccionService;
use Illuminate\Http\Request;

/**
 * Comentarios y reacciones por la API.
 */
class InteraccionController extends Controller
{
    public function comentar(ComentarioRequest $request, Resena $resena, ComentarioService $servicio)
    {
        try {
            $comentario = $servicio->comentar($request->user(), $resena, $request->validated('texto'), $request->boolean('anonimo'));
        } catch (PlataformaException $e) {
            return response()->json(['message' => $e->getMessage()], $e->estadoHttp());
        }

        return (new ComentarioResource($comentario->load('autor:id,name')))->response()->setStatusCode(201);
    }

    public function eliminarComentario(Request $request, Comentario $comentario, ComentarioService $servicio)
    {
        try {
            $servicio->eliminar($request->user(), $comentario);
        } catch (PlataformaException $e) {
            return response()->json(['message' => $e->getMessage()], $e->estadoHttp());
        }

        return response()->noContent();
    }

    public function reaccionar(ReaccionRequest $request, Resena $resena, ReaccionService $servicio)
    {
        try {
            $resultado = $servicio->reaccionar($request->user(), $resena, TipoReaccion::from($request->validated('tipo')));
        } catch (PlataformaException $e) {
            return response()->json(['message' => $e->getMessage()], $e->estadoHttp());
        }

        return response()->json($resultado);
    }

    public function retirarReaccion(Request $request, Resena $resena, ReaccionService $servicio)
    {
        try {
            $resultado = $servicio->retirar($request->user(), $resena);
        } catch (PlataformaException $e) {
            return response()->json(['message' => $e->getMessage()], $e->estadoHttp());
        }

        return response()->json($resultado);
    }
}
