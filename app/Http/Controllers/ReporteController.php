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
                $request->boolean('bloquear'),
            );
        } catch (PlataformaException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($reporte->mensaje_id === null) {
            return back()->with('exito', 'Gracias. Un administrador revisará el contenido reportado.');
        }

        $ademas = array_filter([
            $reporte->oculta_mensaje ? 'ya no se muestra en tu chat' : null,
            $request->boolean('bloquear') ? 'bloqueaste a este contacto' : null,
        ]);

        return back()->with('exito', 'Gracias. Un administrador revisará el mensaje'
            .($ademas ? '; '.implode(' y ', $ademas) : '').'.');
    }
}
