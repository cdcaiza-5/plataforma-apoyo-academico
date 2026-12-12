<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\PlataformaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ActualizarResenaRequest;
use App\Http\Requests\ResenaRequest;
use App\Http\Resources\ResenaResource;
use App\Models\Resena;
use App\Services\ResenaService;
use Illuminate\Http\Request;

class ResenaController extends Controller
{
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
        } catch (PlataformaException $e) {
            return response()->json(['message' => $e->getMessage()], $e->estadoHttp());
        }

        return (new ResenaResource($resena->load(['autor:id,name', 'archivos', 'reacciones'])))
            ->response()->setStatusCode(201);
    }

    public function update(ActualizarResenaRequest $request, Resena $resena, ResenaService $servicio)
    {
        try {
            $resena = $servicio->editar($request->user(), $resena, $request->validated('texto', $resena->texto), (int) $request->validated('calificacion'));
        } catch (PlataformaException $e) {
            return response()->json(['message' => $e->getMessage()], $e->estadoHttp());
        }

        return new ResenaResource($resena->load(['autor:id,name', 'archivos', 'reacciones']));
    }

    public function destroy(Request $request, Resena $resena, ResenaService $servicio)
    {
        try {
            $servicio->eliminar($request->user(), $resena);
        } catch (PlataformaException $e) {
            return response()->json(['message' => $e->getMessage()], $e->estadoHttp());
        }

        return response()->noContent();
    }
}
