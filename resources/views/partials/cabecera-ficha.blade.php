{{-- Cabecera de la ficha de un profesor o materia. Requiere: $elemento, $distribucion --}}
@php
    $esProfesor = $elemento instanceof \App\Models\Profesor;
    $total = array_sum($distribucion);
@endphp

<section class="border-b border-stone-200" aria-labelledby="ficha-titulo">
    <div class="grid gap-6 py-4 sm:py-5 lg:grid-cols-[minmax(0,1fr)_18rem] lg:gap-8">
        <div class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-start">
            @if ($esProfesor)
                <x-avatar :nombre="$elemento->nombre" tamano="xl" />
            @else
                <span class="inline-flex size-14 shrink-0 items-center justify-center rounded-md border border-stone-200 bg-stone-50 text-stone-500" aria-hidden="true">
                    <x-icono nombre="libro" class="size-7" />
                </span>
            @endif

            <div class="min-w-0">
                <p class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-sm text-stone-500">
                    <span class="text-[11px] font-semibold tracking-widest text-stone-900 uppercase">{{ $esProfesor ? 'Profesor' : 'Materia' }}</span>
                    @if ($esProfesor && $elemento->departamento)
                        <span>{{ $elemento->departamento }}</span>
                    @endif
                    @if (! $esProfesor && $elemento->codigo)
                        <span class="font-mono text-xs">{{ $elemento->codigo }}</span>
                    @endif
                    {{-- Las novedades llegan solas por Reverb; solo se avisa cuando la conexión falla. --}}
                    <span data-conexion="iniciando" class="hidden items-center gap-1.5 text-xs font-semibold text-amber-800 data-[conexion=failed]:inline-flex data-[conexion=unavailable]:inline-flex">
                        <span class="size-2 rounded-full bg-amber-500" aria-hidden="true"></span>
                        Sin conexión: recarga para ver lo nuevo
                    </span>
                </p>
                <h1 id="ficha-titulo" class="mt-1 font-serif text-2xl leading-tight font-semibold tracking-tight text-balance text-stone-900 sm:text-3xl">{{ $elemento->nombre }}</h1>

                @unless ($elemento->activo)
                    <p class="mt-3 flex items-start gap-2 border-l-3 border-amber-400 bg-amber-50 py-2 pr-3 pl-3 text-sm text-amber-900">
                        <x-icono nombre="alerta" class="mt-px size-4 shrink-0" />
                        Registro desactivado: no admite nuevas publicaciones. Su historial se conserva.
                    </p>
                @endunless

                @if ($elemento->descripcion)
                    <p class="mt-3 max-w-2xl text-sm leading-relaxed text-stone-600">{{ $elemento->descripcion }}</p>
                @endif

                @php $relacionados = $esProfesor ? $elemento->materias : $elemento->profesores; @endphp
                @if ($relacionados->isNotEmpty())
                    <p class="mt-4 flex flex-wrap items-baseline gap-x-1.5 gap-y-1 text-sm">
                        <span class="text-stone-500">{{ $esProfesor ? 'Materias asociadas' : 'Docentes asociados' }}</span>
                        @foreach ($relacionados as $relacionado)
                            <span>
                                <a href="{{ $relacionado->urlFicha() }}" class="enlace">{{ $relacionado->nombre }}</a>
                                {{-- Asignación inventada por los datos de demostración: se marca para no presentarla como oficial. --}}
                                @if ($relacionado->pivot->referencia)
                                    <span class="text-xs text-stone-500" title="Asignación inventada para la demostración">(de ejemplo)</span>
                                @endif
                            </span>
                            @unless ($loop->last) <span class="text-stone-300" aria-hidden="true">·</span> @endunless
                        @endforeach
                    </p>
                @endif

                <div class="mt-5 flex flex-wrap gap-2">
                    @if ($elemento->activo && ! auth()->user()?->estaBloqueado())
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

        <aside class="border-t border-stone-200 pt-5 lg:border-t-0 lg:border-l lg:pt-0 lg:pl-6" aria-label="Resumen de calificaciones">
            <div class="flex items-center gap-4">
                <span data-promedio-valor class="font-serif text-5xl leading-none font-semibold text-stone-900 tabular-nums">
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

            <ul class="mt-5 grid gap-1.5">
                @foreach ($distribucion as $estrellas => $cantidad)
                    <li class="grid grid-cols-[1.75rem_minmax(0,1fr)_1.75rem] items-center gap-2 text-xs text-stone-500 tabular-nums">
                        <span class="text-right font-semibold text-stone-900">{{ $estrellas }}<span class="text-ambar" aria-hidden="true">★</span></span>
                        <span class="block h-1.5 overflow-hidden rounded-full bg-stone-100">
                            <span class="block h-full rounded-full bg-ambar" style="width: {{ $total > 0 ? round($cantidad / $total * 100) : 0 }}%"></span>
                        </span>
                        <span class="text-right">{{ $cantidad }}</span>
                    </li>
                @endforeach
            </ul>
        </aside>
    </div>
</section>
