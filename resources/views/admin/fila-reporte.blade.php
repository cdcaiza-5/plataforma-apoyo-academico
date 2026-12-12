{{-- Fila de un reporte en listados de administración. Requiere $reporte. --}}
@php $contenido = $reporte->contenido(); @endphp
<a href="{{ route('admin.reportes.show', $reporte) }}" class="group flex items-start gap-4 px-5 py-4 transition hover:bg-stone-50">
    <span @class([
        'mt-0.5 inline-flex size-9 shrink-0 items-center justify-center rounded',
        'bg-rose-50 text-rose-700' => $reporte->estaPendiente(),
        'bg-stone-100 text-stone-500' => ! $reporte->estaPendiente(),
    ])>
        <x-icono :nombre="$reporte->resena_id ? 'estrella' : 'comentario'" class="size-4.5" />
    </span>
    <div class="min-w-0 flex-1">
        <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
            <span class="font-semibold text-stone-900">{{ $reporte->motivo->etiqueta() }}</span>
            <span class="insignia bg-stone-100 text-stone-600">{{ ucfirst($reporte->tipoContenido()) }}</span>
            @if (! $reporte->mensaje_id && $contenido?->trashed())
                <span class="insignia bg-rose-50 text-rose-700">Ya retirado</span>
            @endif
            @unless ($reporte->estaPendiente())
                <span @class([
                    'insignia bg-stone-100 text-stone-700',
                    'bg-rose-50 text-rose-700' => $reporte->decision === \App\Enums\DecisionReporte::Retirado,
                    'bg-marca-50 text-marca-800' => $reporte->decision === \App\Enums\DecisionReporte::Conservado,
                ])>{{ $reporte->decision->etiqueta() }}</span>
            @endunless
        </p>
        <p class="mt-1 line-clamp-1 text-sm text-stone-600">{{ $contenido?->texto ?? ($reporte->mensaje_id ? 'Mensaje con adjuntos' : ($reporte->resena_id ? 'Reseña sin texto' : 'Contenido no disponible')) }}</p>
        <p class="mt-1 text-xs text-stone-500">
            Reportado por {{ $reporte->reportante->name }} · <x-fecha :valor="$reporte->created_at" />
            @if (! $reporte->estaPendiente() && $reporte->resolutor)
                · resuelto por {{ $reporte->resolutor->name }} <x-fecha :valor="$reporte->resuelto_en" />
            @endif
        </p>
    </div>
    <x-icono nombre="flecha-der" class="mt-2 size-4 shrink-0 text-stone-300 group-hover:text-stone-500" />
</a>
