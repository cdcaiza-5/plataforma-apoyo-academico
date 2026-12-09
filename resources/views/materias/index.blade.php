@extends('layouts.app')

@section('titulo', 'Materias')

@section('contenido')
    <div class="mx-auto max-w-6xl px-4 pt-8 sm:px-6">
        <header class="flex flex-col gap-5 border-b border-stone-200 pb-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="titulo-pagina">Materias</h1>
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

        @if ($materias->isEmpty())
            <x-vacio icono="buscar" :titulo="$q !== '' ? 'Ninguna materia coincide con «'.$q.'»' : 'Todavía no hay materias registradas'" class="mt-8">
                @if ($q !== '') <a href="{{ route('materias.index') }}" class="enlace">Ver todas las materias</a> @endif
            </x-vacio>
        @else
            <p class="mt-4 text-sm text-stone-500">{{ $materias->total() }} {{ $materias->total() === 1 ? 'materia' : 'materias' }}</p>

            <div class="mt-2 border-t border-stone-200">
                @foreach ($materias as $materia)
                    <x-tarjeta-elemento :elemento="$materia">
                        <p class="mt-1 flex items-center gap-1.5 text-sm text-stone-500">
                            <x-icono nombre="carpeta" class="size-3.5" />
                            {{ $materia->recursos_count }} {{ $materia->recursos_count === 1 ? 'recurso' : 'recursos' }} de estudio
                        </p>
                    </x-tarjeta-elemento>
                @endforeach
            </div>

            {{ $materias->links('partials.paginacion') }}
        @endif
    </div>
@endsection
