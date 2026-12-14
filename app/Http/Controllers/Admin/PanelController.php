<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EstadoReporte;
use App\Http\Controllers\Controller;
use App\Models\Comentario;
use App\Models\Recurso;
use App\Models\Reporte;
use App\Models\Resena;
use App\Models\User;

class PanelController extends Controller
{
    public function index()
    {
        return response()->view('admin.panel', [
            'pendientes' => Reporte::where('estado', EstadoReporte::Pendiente)->count(),
            'totales' => [
                'usuarios' => User::count(),
                'resenas' => Resena::count(),
                'comentarios' => Comentario::count(),
                'recursos' => Recurso::count(),
            ],
            'ultimosReportes' => Reporte::with(['reportante:id,name', 'resena', 'comentario', 'mensaje'])
                ->where('estado', EstadoReporte::Pendiente)->oldest()->limit(5)->get(),
        ])->header('Cache-Control', 'private, no-store');
    }
}
