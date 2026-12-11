@extends('layouts.app')

@section('titulo', 'Materias')

@section('contenido')
    <div class="mx-auto max-w-6xl px-4 pt-8 sm:px-6">
        <header class="flex flex-col gap-5 border-b border-stone-200 pb-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="titulo-pagina">{{ $porSemestre ? 'Materias por semestre' : 'Todas las materias' }}</h1>
                <p class="mt-1 text-stone-500">Reseñas y recursos de estudio organizados por asignatura.</p>
            </div>
            <form method="GET" class="w-full sm:w-90" role="search">
                <label class="relative block">
                    <span class="sr-only">Filtrar por nombre</span>
                    <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-stone-500" />
                    <input type="search" name="q" value="{{ $q }}" placeholder="Filtrar por nombre o código…" class="campo py-2 pr-3 pl-9">
                </label>
            </form>
        </header>
        <nav class="mt-5 flex flex-wrap gap-2" aria-label="Vistas del catálogo">
            <a href="{{ route('materias.index', ['q' => $q]) }}" class="{{ $porSemestre ? 'btn-secundario' : 'btn-primario' }}" @if (! $porSemestre) aria-current="page" @endif>Todas las materias</a>
            <a href="{{ route('materias.semestres', ['q' => $q]) }}" class="{{ $porSemestre ? 'btn-primario' : 'btn-secundario' }}" @if ($porSemestre) aria-current="page" @endif>Por semestre</a>
            <a href="{{ route('materias.malla') }}" class="btn-secundario">Malla de Software</a>
        </nav>

        @if ($materias->isEmpty())
            <x-vacio icono="buscar" :titulo="$q !== '' ? 'Ninguna materia coincide con «'.$q.'»' : 'Todavía no hay materias registradas'" class="mt-8">
                @if ($q !== '') <a href="{{ route('materias.index') }}" class="enlace">Ver todas las materias</a> @endif
            </x-vacio>
        @elseif ($porSemestre)
            <div class="mt-6 grid gap-4 pb-10 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($materias->groupBy(fn ($materia) => $materia->semestre ?? 9)->sortKeys() as $semestre => $grupo)
                    <section class="tarjeta p-5">
                        <h2 class="font-serif text-xl font-semibold">{{ $semestre === 9 ? 'Sin semestre asignado' : 'Semestre '.$semestre }}</h2>
                        <ul class="mt-3 divide-y divide-stone-200">
                            @foreach ($grupo as $materia)
                                <li class="py-2">
                                    <a href="{{ $materia->urlFicha() }}" class="enlace">{{ $materia->nombre }}</a>
                                    <span class="block font-mono text-xs text-stone-500">{{ $materia->codigo }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>
        @else
            <p class="mt-4 text-sm text-stone-500">{{ $materias->total() }} {{ $materias->total() === 1 ? 'materia' : 'materias' }}</p>

            <div class="mt-2 border-t border-stone-200">
                @foreach ($materias as $materia)
                    <x-tarjeta-elemento :elemento="$materia">
                        <p class="mt-1 flex items-center gap-1.5 text-sm text-stone-500">
                            <x-icono nombre="carpeta" class="size-3.5" />
                            @if ($materia->semestre) Semestre {{ $materia->semestre }} · @endif
                            {{ $materia->recursos_count }} {{ $materia->recursos_count === 1 ? 'recurso' : 'recursos' }} de estudio
                        </p>
                    </x-tarjeta-elemento>
                @endforeach
            </div>

            {{ $materias->links('partials.paginacion') }}
        @endif
    </div>
@endsection
