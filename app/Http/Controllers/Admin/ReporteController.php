<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DecisionReporte;
use App\Enums\EstadoReporte;
use App\Exceptions\PlataformaException;
use App\Http\Controllers\Controller;
use App\Models\Reporte;
use App\Services\ModeracionService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReporteController extends Controller
{
    public function index(Request $request)
    {
        $estado = EstadoReporte::tryFrom((string) $request->query('estado')) ?? EstadoReporte::Pendiente;

        return view('admin.reportes.index', [
            'estado' => $estado,
            'conteo' => Reporte::selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado'),
            'reportes' => Reporte::with(['reportante:id,name', 'resolutor:id,name', 'resena.autor:id,name', 'comentario.autor:id,name'])
                ->where('estado', $estado)
                ->when($estado === EstadoReporte::Pendiente, fn ($q) => $q->oldest(), fn ($q) => $q->latest('resuelto_en'))
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function show(Reporte $reporte)
    {
        $reporte->load([
            'reportante:id,name',
            'resolutor:id,name',
            'resena' => fn ($q) => $q->with(['autor:id,name', 'profesor:id,nombre', 'materia:id,nombre', 'archivos']),
            'comentario' => fn ($q) => $q->with(['autor:id,name', 'resena' => fn ($r) => $r->withTrashed()->with(['profesor:id,nombre', 'materia:id,nombre'])]),
        ]);

        $columna = $reporte->resena_id ? 'resena_id' : 'comentario_id';

        return view('admin.reportes.show', [
            'reporte' => $reporte,
            'otros' => Reporte::with('reportante:id,name')
                ->where($columna, $reporte->{$columna})
                ->whereKeyNot($reporte->id)
                ->latest()
                ->get(),
        ]);
    }

    public function resolver(Request $request, Reporte $reporte, ModeracionService $servicio)
    {
        $datos = $request->validate([
            'decision' => ['required', Rule::enum(DecisionReporte::class)],
        ]);

        try {
            $cerrados = $servicio->resolver($request->user(), $reporte, DecisionReporte::from($datos['decision']));
        } catch (PlataformaException $e) {
            return back()->with('error', $e->getMessage());
        }

        $decision = DecisionReporte::from($datos['decision']);
        $extra = $cerrados > 1 ? " Se cerraron {$cerrados} reportes sobre el mismo contenido." : '';

        return redirect()->route('admin.reportes.index')
            ->with('exito', "Reporte resuelto: {$decision->etiqueta()}.".$extra);
    }
}
