<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DecisionReporte;
use App\Enums\EstadoReporte;
use App\Exceptions\PlataformaException;
use App\Http\Controllers\Controller;
use App\Models\AdjuntoMensaje;
use App\Models\Reporte;
use App\Services\ArchivoService;
use App\Services\ModeracionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ReporteController extends Controller
{
    public function index(Request $request)
    {
        $estado = EstadoReporte::tryFrom((string) $request->query('estado')) ?? EstadoReporte::Pendiente;

        return response()->view('admin.reportes.index', [
            'estado' => $estado,
            'conteo' => Reporte::selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado'),
            'reportes' => Reporte::with(['reportante:id,name', 'resolutor:id,name', 'resena.autor:id,name', 'comentario.autor:id,name', 'mensaje.autor:id,name'])
                ->where('estado', $estado)
                ->when($estado === EstadoReporte::Pendiente, fn ($q) => $q->oldest(), fn ($q) => $q->latest('resuelto_en'))
                ->paginate(15)
                ->withQueryString(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function show(Reporte $reporte)
    {
        $reporte->load([
            'reportante:id,name',
            'resolutor:id,name',
            'mensaje.autor',
            'mensaje.adjuntos',
            'resena' => fn ($q) => $q->with(['autor', 'profesor:id,nombre', 'materia:id,nombre', 'archivos']),
            'comentario' => fn ($q) => $q->with(['autor', 'resena' => fn ($r) => $r->withTrashed()->with(['profesor:id,nombre', 'materia:id,nombre'])]),
        ]);

        $columna = $reporte->columnaContenido();

        return response()->view('admin.reportes.show', [
            'reporte' => $reporte,
            'otros' => Reporte::with('reportante:id,name')
                ->where($columna, $reporte->{$columna})
                ->whereKeyNot($reporte->id)
                ->latest()
                ->get(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function adjunto(Reporte $reporte, AdjuntoMensaje $adjunto, ArchivoService $archivos)
    {
        abort_unless($reporte->mensaje_id === $adjunto->mensaje_id, 404);

        return $archivos->servirAdjuntoMensaje($adjunto);
    }

    public function gif(Reporte $reporte)
    {
        $ruta = $reporte->mensaje?->gif;
        $disco = Storage::disk(ArchivoService::DISCO);
        abort_unless($ruta && $disco->exists($ruta), 404);

        return $disco->response($ruta, 'imagen.gif', [
            'Content-Type' => 'image/gif',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function resolver(Request $request, Reporte $reporte, ModeracionService $servicio)
    {
        $datos = $request->validate([
            'decision' => ['required', Rule::enum(DecisionReporte::class)],
            'advertencia' => ['required_if:decision,advertido', 'nullable', 'string', 'max:500'],
        ]);

        try {
            $cerrados = $servicio->resolver($request->user(), $reporte, DecisionReporte::from($datos['decision']), $datos['advertencia'] ?? null);
        } catch (PlataformaException $e) {
            return back()->with('error', $e->getMessage());
        }

        $decision = DecisionReporte::from($datos['decision']);
        $extra = $cerrados > 1 ? " Se cerraron {$cerrados} reportes sobre el mismo contenido." : '';

        return redirect()->route('admin.reportes.index')
            ->with('exito', "Reporte resuelto: {$decision->etiqueta()}.".$extra);
    }
}
