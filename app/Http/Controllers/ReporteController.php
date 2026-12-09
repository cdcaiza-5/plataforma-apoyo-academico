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
            $servicio->reportar(
                $request->user(),
                $request->validated('tipo'),
                (int) $request->validated('id'),
                MotivoReporte::from($request->validated('motivo')),
                $request->validated('detalle'),
            );
        } catch (PlataformaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'Gracias. Un administrador revisará el contenido reportado.');
    }
}
