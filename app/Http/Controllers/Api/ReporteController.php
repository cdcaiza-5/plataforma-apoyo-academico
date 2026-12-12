<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoReporte;
use App\Http\Controllers\Controller;
use App\Http\Resources\ReporteResource;
use App\Models\Reporte;

/**
 * Solo administradores (middleware "admin" sobre el guard api).
 */
class ReporteController extends Controller
{
    public function pendientes()
    {
        return ReporteResource::collection(
            Reporte::with(['reportante:id,name', 'resena', 'comentario', 'mensaje'])
                ->where('estado', EstadoReporte::Pendiente)
                ->oldest()
                ->paginate(20)
        );
    }
}
