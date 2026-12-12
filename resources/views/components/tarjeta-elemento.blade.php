@props(['elemento' => null, 'rango' => null, 'recursos' => null])

@php
    $esProfesor = $elemento instanceof \App\Models\Profesor;
    $clases = 'fila group'.($rango !== null ? ' fila--rango' : '');
@endphp

{{-- Fila de lista con separador: sirve para catálogos, rankings y resultados de búsqueda.
     Con «recursos» (catálogo de materias) suma una columna fija a la derecha para que se compare de un vistazo. --}}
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
            <span class="text-sm text-stone-400">Sin reseñas</span>
        @endif
        @if ($recursos !== null)
            <span @class([
                'ml-2 inline-flex w-34 items-center gap-1.5 border-l border-stone-200 pl-4 text-sm whitespace-nowrap max-sm:ml-0 max-sm:basis-full max-sm:border-0 max-sm:pl-0',
                'font-medium text-marca-700' => $recursos > 0,
                'text-stone-400' => $recursos === 0,
            ])>
                <x-icono nombre="carpeta" class="size-4 shrink-0" />
                {{ $recursos === 0 ? 'Sin recursos' : $recursos.' '.($recursos === 1 ? 'recurso' : 'recursos') }}
            </span>
        @endif
    </div>
</a>
