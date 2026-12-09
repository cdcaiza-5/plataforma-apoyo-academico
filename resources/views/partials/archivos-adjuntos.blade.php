{{-- Requiere: $archivos (colección de App\Models\Archivo) --}}
@php [$imagenes, $documentos] = $archivos->partition(fn ($a) => $a->esImagen()); @endphp

@if ($imagenes->isNotEmpty())
    <div class="mt-4 flex flex-wrap gap-2">
        @foreach ($imagenes as $archivo)
            <a href="{{ route('archivos.ver', $archivo) }}" target="_blank" rel="noopener"
                class="group relative block size-24 overflow-hidden rounded-xl border border-stone-200 bg-stone-100 sm:size-28"
                title="{{ $archivo->nombre_original }} · {{ $archivo->tamanoLegible() }}">
                <img src="{{ route('archivos.ver', $archivo) }}" alt="{{ $archivo->nombre_original }}" loading="lazy"
                    class="size-full object-cover transition group-hover:scale-105">
            </a>
        @endforeach
    </div>
@endif

@if ($documentos->isNotEmpty())
    <ul class="mt-3 grid gap-2 sm:grid-cols-2">
        @foreach ($documentos as $archivo)
            <li class="flex items-center gap-3 rounded-xl border border-stone-200 bg-stone-50/70 px-3 py-2.5">
                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-rose-100 text-rose-700">
                    <x-icono nombre="documento" class="size-4.5" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-stone-800">{{ $archivo->nombre_original }}</p>
                    <p class="text-xs text-stone-500">PDF · {{ $archivo->tamanoLegible() }}</p>
                </div>
                <a href="{{ route('archivos.ver', $archivo) }}" target="_blank" rel="noopener" class="btn-fantasma btn-chico" title="Abrir">
                    <x-icono nombre="ojo" class="size-4" /><span class="sr-only">Abrir</span>
                </a>
                <a href="{{ route('archivos.descargar', $archivo) }}" class="btn-fantasma btn-chico" title="Descargar">
                    <x-icono nombre="descargar" class="size-4" /><span class="sr-only">Descargar</span>
                </a>
            </li>
        @endforeach
    </ul>
@endif
