@props(['elemento'])

@php $esProfesor = $elemento instanceof \App\Models\Profesor; @endphp

<a href="{{ $elemento->urlFicha() }}"
    {{ $attributes->merge(['class' => 'tarjeta group flex flex-col p-5 transition hover:-translate-y-0.5 hover:border-marca-200 hover:shadow-elevada']) }}>
    <div class="flex items-start gap-3.5">
        @if ($esProfesor)
            <x-avatar :nombre="$elemento->nombre" tamano="lg" />
        @else
            <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-2xl bg-marca-50 text-marca-700">
                <x-icono nombre="libro" class="size-6" />
            </span>
        @endif
        <div class="min-w-0 flex-1">
            <p class="font-semibold leading-snug text-stone-900 group-hover:text-marca-800">{{ $elemento->nombre }}</p>
            <p class="mt-0.5 truncate text-sm text-stone-500">
                @if ($esProfesor)
                    {{ $elemento->departamento ?? 'Departamento no registrado' }}
                @else
                    {{ $elemento->codigo ?? 'Materia' }}
                @endif
            </p>
        </div>
        @unless ($elemento->activo)
            <span class="insignia bg-stone-100 text-stone-600">Inactivo</span>
        @endunless
    </div>

    <div class="mt-4 flex items-center gap-2 border-t border-stone-100 pt-3.5">
        @if ($elemento->tieneCalificaciones())
            <span class="text-lg font-bold text-stone-900">{{ $elemento->promedioTexto() }}</span>
            <x-estrellas :valor="$elemento->promedio" tamano="sm" />
            <span class="ml-auto text-xs font-medium text-stone-500">
                {{ $elemento->total_resenas }} {{ $elemento->total_resenas === 1 ? 'reseña' : 'reseñas' }}
            </span>
        @else
            <span class="text-sm text-stone-400">Sin calificaciones</span>
        @endif
    </div>

    {{ $slot }}
</a>
