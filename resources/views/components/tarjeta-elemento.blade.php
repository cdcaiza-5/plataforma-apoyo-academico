@props(['elemento' => null, 'rango' => null])

@php
    $esProfesor = $elemento instanceof \App\Models\Profesor;
    $clases = 'fila group'.($rango !== null ? ' fila--rango' : '');
@endphp

{{-- Fila de lista con separador: sirve para catálogos, rankings y resultados de búsqueda. --}}
<a href="{{ $elemento->urlFicha() }}" {{ $attributes->merge(['class' => $clases]) }}>
    @if ($rango !== null)
        <span class="font-serif text-lg font-semibold text-stone-500 tabular-nums">{{ $rango }}</span>
    @endif

    @if ($esProfesor)
        <x-avatar :nombre="$elemento->nombre" />
    @else
        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-md border border-stone-200 bg-stone-50 text-stone-500" aria-hidden="true">
            <x-icono nombre="libro" class="size-5" />
        </span>
    @endif

    <div class="min-w-0">
        <p class="flex flex-wrap items-center gap-2">
            <span class="font-semibold text-stone-900 group-hover:text-marca-800">{{ $elemento->nombre }}</span>
            @unless ($elemento->activo)
                <span class="insignia">Inactivo</span>
            @endunless
        </p>
        <p class="truncate text-sm text-stone-500">
            @if ($esProfesor)
                {{ $elemento->departamento ?? 'Departamento no registrado' }}
            @else
                <span class="font-mono text-xs">{{ $elemento->codigo ?? 'Materia' }}</span>
            @endif
        </p>
        {{ $slot }}
    </div>

    <div class="fila__nota">
        @if ($elemento->tieneCalificaciones())
            <span class="cifra text-stone-900">{{ $elemento->promedioTexto() }}</span>
            <x-estrellas :valor="$elemento->promedio" tamano="sm" />
            <span class="min-w-18 text-right text-sm text-stone-500">
                {{ $elemento->total_resenas }} {{ $elemento->total_resenas === 1 ? 'reseña' : 'reseñas' }}
            </span>
        @else
            <span class="text-sm text-stone-500">Sin calificaciones</span>
        @endif
    </div>
</a>
