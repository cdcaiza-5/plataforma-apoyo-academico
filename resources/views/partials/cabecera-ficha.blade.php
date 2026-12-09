{{-- Cabecera de la ficha de un profesor o materia. Requiere: $elemento, $distribucion --}}
@php
    $esProfesor = $elemento instanceof \App\Models\Profesor;
    $total = array_sum($distribucion);
@endphp

<section class="tarjeta overflow-hidden">
    <div class="h-1.5 bg-gradient-to-r from-marca-600 via-marca-400 to-amber-300"></div>
    <div class="grid gap-6 p-6 sm:p-8 lg:grid-cols-[1fr_18rem]">
        <div class="flex min-w-0 flex-col gap-5 sm:flex-row sm:items-start">
            @if ($esProfesor)
                <x-avatar :nombre="$elemento->nombre" tamano="xl" />
            @else
                <span class="inline-flex size-20 shrink-0 items-center justify-center rounded-3xl bg-marca-50 text-marca-700">
                    <x-icono nombre="libro" class="size-9" />
                </span>
            @endif

            <div class="min-w-0">
                <p class="flex flex-wrap items-center gap-2 text-xs font-semibold tracking-wider text-marca-700 uppercase">
                    {{ $esProfesor ? 'Profesor' : 'Materia' }}
                    @if (! $esProfesor && $elemento->codigo)
                        <span class="insignia bg-stone-100 tracking-normal text-stone-600 normal-case">{{ $elemento->codigo }}</span>
                    @endif
                    <span data-conexion="iniciando" class="group/con inline-flex items-center gap-1.5 font-medium tracking-normal text-stone-400 normal-case" title="Actualizaciones en tiempo real">
                        <span class="size-2 rounded-full bg-stone-300 group-data-[conexion=connected]/con:animate-pulse group-data-[conexion=connected]/con:bg-marca-500"></span>
                        <span class="group-data-[conexion=connected]/con:hidden">sin conexión en vivo</span>
                        <span class="hidden group-data-[conexion=connected]/con:inline text-marca-700">en vivo</span>
                    </span>
                </p>
                <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-balance text-stone-900 sm:text-3xl">{{ $elemento->nombre }}</h1>
                @if ($esProfesor)
                    <p class="mt-1 text-stone-500">{{ $elemento->departamento ?? 'Departamento no registrado' }}</p>
                @endif

                @unless ($elemento->activo)
                    <p class="mt-3 inline-flex items-start gap-2 rounded-xl bg-amber-50 px-3 py-2 text-sm text-amber-900">
                        <x-icono nombre="alerta" class="mt-px size-4" />
                        Registro desactivado: no admite nuevas publicaciones. Su historial se conserva.
                    </p>
                @endunless

                @if ($elemento->descripcion)
                    <p class="mt-3 max-w-2xl text-sm leading-relaxed text-stone-600">{{ $elemento->descripcion }}</p>
                @endif

                @php $relacionados = $esProfesor ? $elemento->materias : $elemento->profesores; @endphp
                @if ($relacionados->isNotEmpty())
                    <div class="mt-4">
                        <p class="mb-2 text-xs font-semibold text-stone-500">{{ $esProfesor ? 'Materias que dicta' : 'Profesores que la dictan' }}</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($relacionados as $relacionado)
                                <a href="{{ $relacionado->urlFicha() }}" class="insignia border border-stone-200 bg-white py-1 font-medium text-stone-700 hover:border-marca-300 hover:text-marca-800">
                                    {{ $relacionado->nombre }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="mt-5 flex flex-wrap gap-2">
                    @if ($elemento->activo)
                        <a href="{{ route('resenas.create', [$elemento->tipo() => $elemento->id]) }}" class="btn-primario">
                            <x-icono nombre="estrella" class="size-4" /> Escribir reseña
                        </a>
                        @unless ($esProfesor)
                            <a href="{{ route('recursos.create', ['materia' => $elemento->id]) }}" class="btn-secundario">
                                <x-icono nombre="subir" class="size-4" /> Compartir recurso
                            </a>
                        @endunless
                    @endif
                </div>
            </div>
        </div>

        <aside class="rounded-2xl bg-stone-50 p-5" aria-label="Resumen de calificaciones">
            <div class="flex items-center gap-4">
                <span data-promedio-valor class="text-5xl font-bold tracking-tight text-stone-900 tabular-nums">
                    {{ $elemento->tieneCalificaciones() ? $elemento->promedioTexto() : '—' }}
                </span>
                <div>
                    <x-estrellas :valor="$elemento->promedio ?? 0" tamano="md" :con-datos="true" />
                    <p data-promedio-total class="mt-1 text-sm text-stone-500">
                        @if ($elemento->tieneCalificaciones())
                            {{ $elemento->total_resenas }} {{ $elemento->total_resenas === 1 ? 'reseña' : 'reseñas' }}
                        @else
                            Sin calificaciones
                        @endif
                    </p>
                </div>
            </div>

            <ul class="mt-5 space-y-1.5">
                @foreach ($distribucion as $estrellas => $cantidad)
                    <li class="flex items-center gap-2 text-xs text-stone-500">
                        <span class="w-6 font-semibold text-stone-600 tabular-nums">{{ $estrellas }}★</span>
                        <span class="h-2 flex-1 overflow-hidden rounded-full bg-stone-200">
                            <span class="block h-full rounded-full bg-amber-400" style="width: {{ $total > 0 ? round($cantidad / $total * 100) : 0 }}%"></span>
                        </span>
                        <span class="w-6 text-right tabular-nums">{{ $cantidad }}</span>
                    </li>
                @endforeach
            </ul>
        </aside>
    </div>
</section>
