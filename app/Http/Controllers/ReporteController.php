<?php

namespace App\Http\Controllers;

use App\Enums\MotivoReporte;
use App\Exceptions\PlataformaException;
use App\Http\Requests\ReporteRequest;
use App\Services\ReporteService;

class ReporteController extends Controller
{
    public function store(ReporteRequest $request, ReporteService $servicio)
    {
        try {
            $reporte = $servicio->reportar(
                $request->user(),
                $request->validated('tipo'),
                (int) $request->validated('id'),
                MotivoReporte::from($request->validated('motivo')),
                $request->validated('detalle'),
                $request->boolean('ocultar'),
            );
        } catch (PlataformaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', $reporte->oculta_mensaje
            ? 'Gracias. Un administrador revisará el mensaje; ya no se muestra en tu chat.'
            : 'Gracias. Un administrador revisará el contenido reportado.');
    }
}
