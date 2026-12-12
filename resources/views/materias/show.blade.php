@extends('layouts.app')

@section('titulo', $materia->nombre)

@section('contenido')
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <nav class="flex flex-wrap gap-x-1.5 gap-y-1 py-4 text-sm text-stone-500" aria-label="Ruta">
            <a href="{{ route('materias.index') }}" class="enlace">Materias</a>
            <span class="text-stone-300" aria-hidden="true">/</span>
            <span class="text-stone-800" aria-current="page">{{ $materia->nombre }}</span>
        </nav>

        @include('partials.cabecera-ficha', ['elemento' => $materia])

        {{-- Pestañas --}}
        @if ($materia->semestre)
            <p class="mt-4 text-sm text-stone-600">Semestre {{ $materia->semestre }} · <a class="enlace" href="{{ route('materias.malla') }}">Malla de Software</a></p>
            @include('partials.malla-materia')
        @endif
        <div class="mt-6 flex gap-1 border-b border-stone-200" role="tablist">
            @foreach (['resenas' => ['Reseñas', $materia->total_resenas, 'estrella'], 'recursos' => ['Recursos de estudio', $materia->recursos_count, 'carpeta']] as $clave => [$etiqueta, $cantidad, $icono])
                <a href="{{ route('materias.show', [$materia, 'pestana' => $clave]) }}" role="tab" aria-selected="{{ $pestana === $clave ? 'true' : 'false' }}"
                    @class([
                        '-mb-px inline-flex items-center gap-2 border-b-2 px-3 py-2.5 text-sm font-medium transition',
                        'border-marca-600 text-stone-900' => $pestana === $clave,
                        'border-transparent text-stone-500 hover:text-stone-800' => $pestana !== $clave,
                    ])>
                    <x-icono :nombre="$icono" class="size-4" /> {{ $etiqueta }}
                    <span class="insignia bg-stone-100">{{ $cantidad }}</span>
                </a>
            @endforeach
        </div>

        <section class="pt-6">
            @if ($pestana === 'resenas')
                @if ($materia->profesores->isNotEmpty() || $resenas->total() > 1)
                    <div class="mb-4 flex flex-wrap items-center justify-end gap-2">
                        @if ($materia->profesores->isNotEmpty())
                            <form method="GET" class="flex items-center gap-2">
                                <input type="hidden" name="orden" value="{{ $orden->value }}">
                                <label>
                                    <span class="sr-only">Ver reseñas con un profesor</span>
                                    <select class="campo w-auto max-w-[16rem] py-1.5 pr-8" name="profesor" onchange="this.form.submit()">
                                        <option value="">Todos los profesores</option>
                                        @foreach ($materia->profesores as $profesor)
                                            <option value="{{ $profesor->id }}" @selected($docente === $profesor->id)>{{ $profesor->nombre }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <noscript><button class="btn-secundario btn-chico">Filtrar</button></noscript>
                            </form>
                        @endif
                        @if ($resenas->total() > 1)
                            @include('partials.orden', ['orden' => $orden, 'extra' => ['pestana' => 'resenas', 'profesor' => $docente]])
                        @endif
                    </div>
                @endif

                <div>
                    @include('partials.novedades')

                    @forelse ($resenas as $resena)
                        @include('partials.resena', ['resena' => $resena, 'favoritas' => $favoritas, 'ficha' => 'materia'])
                    @empty
                        <x-vacio icono="estrella" :titulo="$docente ? 'Aún no hay reseñas con este profesor' : 'Esta materia todavía no tiene reseñas'" class="mt-6">
                            @if ($materia->activo && ! auth()->user()?->estaBloqueado())
                                <a href="{{ route('resenas.create', ['materia' => $materia->id, 'docente' => $docente]) }}" class="enlace">Escribe la primera reseña</a>.
                            @endif
                        </x-vacio>
                    @endforelse
                </div>

                {{ $resenas->links('partials.paginacion') }}
            @else
                <div class="space-y-4">
                    @include('partials.novedades')

                    @forelse ($recursos as $recurso)
                        @include('partials.recurso', ['recurso' => $recurso, 'favoritos' => $recursosFavoritos])
                    @empty
                        <x-vacio icono="carpeta" titulo="Aún no hay recursos para esta materia" class="mt-6">
                            @if ($materia->activo && ! auth()->user()?->estaBloqueado())
                                Comparte apuntes, guías o ejercicios en PDF o imagen. <a href="{{ route('recursos.create', ['materia' => $materia->id]) }}" class="enlace">Compartir un recurso</a>.
                            @endif
                        </x-vacio>
                    @endforelse
                </div>

                {{ $recursos->links('partials.paginacion') }}
            @endif
        </section>
    </div>

    @include('partials.tiempo-real', ['canal' => $materia->canal()])
@endsection
