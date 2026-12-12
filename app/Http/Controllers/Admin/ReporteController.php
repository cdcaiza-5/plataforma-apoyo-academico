<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DecisionReporte;
use App\Enums\DuracionBloqueo;
use App\Enums\EstadoReporte;
use App\Enums\TipoSancion;
use App\Exceptions\PlataformaException;
use App\Http\Controllers\Concerns\SirveAdjuntosDeMensajes;
use App\Http\Controllers\Controller;
use App\Models\AdjuntoMensaje;
use App\Models\Reporte;
use App\Models\Sancion;
use App\Services\ArchivoService;
use App\Services\ModeracionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ReporteController extends Controller
{
    use SirveAdjuntosDeMensajes;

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
        $autor = $reporte->contenido()?->autor;

        return response()->view('admin.reportes.show', [
            'reporte' => $reporte,
            'sancionDelReporte' => $reporte->sancion,
            // Sin la regla de «advertir antes de bloquear», el historial es lo que orienta la decisión.
            'historial' => $autor === null ? collect() : Sancion::with(['administrador:id,name', 'levantador:id,name'])
                ->where('user_id', $autor->id)
                ->latest()->orderByDesc('id')
                ->get(),
            'otros' => Reporte::with('reportante:id,name')
                ->where($columna, $reporte->{$columna})
                ->whereKeyNot($reporte->id)
                ->latest()
                ->get(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function adjunto(Reporte $reporte, AdjuntoMensaje $adjunto)
    {
        abort_unless($reporte->mensaje_id === $adjunto->mensaje_id, 404);

        return $this->responderAdjunto($adjunto);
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
            'sancion' => ['nullable', Rule::enum(TipoSancion::class)],
            'duracion' => ['nullable', 'required_if:sancion,bloqueo', Rule::enum(DuracionBloqueo::class)],
            'motivo' => ['nullable', 'required_with:sancion', 'string', 'max:500'],
        ], [
            'motivo.required_with' => 'Escribe el motivo de la sanción: el autor lo verá en su cuenta.',
            'duracion.required_if' => 'Elige cuánto dura el bloqueo.',
        ]);

        $decision = DecisionReporte::from($datos['decision']);
        $sancion = TipoSancion::tryFrom($datos['sancion'] ?? '');
        $duracion = $sancion === TipoSancion::Bloqueo ? DuracionBloqueo::tryFrom($datos['duracion'] ?? '') : null;

        try {
            $cerrados = $servicio->resolver($request->user(), $reporte, $decision, $sancion, $datos['motivo'] ?? null, $duracion);
        } catch (PlataformaException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $resumen = $decision->etiqueta().match ($sancion) {
            TipoSancion::Advertencia => ' y advertencia enviada',
            TipoSancion::Bloqueo => ' y cuenta bloqueada ('.mb_strtolower($duracion->etiqueta()).')',
            null => '',
        };
        $extra = $cerrados > 1 ? " Se cerraron {$cerrados} reportes sobre el mismo contenido." : '';

        return redirect()->route('admin.reportes.index')
            ->with('exito', "Reporte resuelto: {$resumen}.".$extra);
    }
}
