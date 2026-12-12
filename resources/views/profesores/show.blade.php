@extends('layouts.app')

@section('titulo', $profesor->nombre)

@section('contenido')
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <nav class="flex flex-wrap gap-x-1.5 gap-y-1 py-4 text-sm text-stone-500" aria-label="Ruta">
            <a href="{{ route('profesores.index') }}" class="enlace">Profesores</a>
            <span class="text-stone-300" aria-hidden="true">/</span>
            <span class="text-stone-800" aria-current="page">{{ $profesor->nombre }}</span>
        </nav>

        @include('partials.cabecera-ficha', ['elemento' => $profesor])

        <section class="pt-6" aria-labelledby="titulo-resenas">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-stone-200 pb-3">
                <h2 id="titulo-resenas" class="titulo-seccion">Reseñas <span class="font-sans text-base font-normal text-stone-400">({{ $resenas->total() }})</span></h2>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($materiasResenadas->isNotEmpty())
                        <form method="GET" class="flex items-center gap-2">
                            <input type="hidden" name="orden" value="{{ $orden->value }}">
                            <label>
                                <span class="sr-only">Ver reseñas de una materia</span>
                                <select class="campo w-auto max-w-[16rem] py-1.5 pr-8" name="materia" onchange="this.form.submit()">
                                    <option value="">Todas las materias</option>
                                    @foreach ($materiasResenadas as $asignatura)
                                        <option value="{{ $asignatura->id }}" @selected($materiaFiltro === $asignatura->id)>{{ $asignatura->nombre }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <noscript><button class="btn-secundario btn-chico">Filtrar</button></noscript>
                        </form>
                    @endif
                    @if ($resenas->total() > 1)
                        @include('partials.orden', ['orden' => $orden, 'extra' => ['materia' => $materiaFiltro]])
                    @endif
                </div>
            </div>

            <div>
                @include('partials.novedades')

                @forelse ($resenas as $resena)
                    @include('partials.resena', ['resena' => $resena, 'favoritas' => $favoritas, 'ficha' => 'profesor'])
                @empty
                    <x-vacio icono="estrella" titulo="Este profesor todavía no tiene reseñas" class="mt-6">
                        @if ($profesor->activo && ! auth()->user()?->estaBloqueado())
                            ¿Tomaste clases con {{ $profesor->nombre }}? <a href="{{ route('resenas.create', ['profesor' => $profesor->id]) }}" class="enlace">Escribe la primera reseña</a>.
                        @endif
                    </x-vacio>
                @endforelse
            </div>

            {{ $resenas->links('partials.paginacion') }}
        </section>
    </div>

    @include('partials.tiempo-real', ['canal' => $profesor->canal()])
@endsection
