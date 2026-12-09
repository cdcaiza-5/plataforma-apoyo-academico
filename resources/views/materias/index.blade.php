@extends('layouts.app')

@section('titulo', 'Materias')

@section('contenido')
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-stone-900">Materias</h1>
                <p class="mt-1 text-stone-500">Reseñas y recursos de estudio organizados por asignatura.</p>
            </div>
            <form method="GET" class="flex w-full gap-2 sm:w-96" role="search">
                <label class="relative flex-1">
                    <span class="sr-only">Buscar materia</span>
                    <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-stone-400" />
                    <input type="search" name="q" value="{{ $q }}" placeholder="Buscar por nombre…" class="campo pl-9">
                </label>
                <button class="btn-secundario">Buscar</button>
            </form>
        </div>

        @if ($materias->isEmpty())
            <x-vacio icono="buscar" :titulo="$q !== '' ? 'Ninguna materia coincide con «'.$q.'»' : 'Todavía no hay materias registradas'" class="mt-8">
                @if ($q !== '') <a href="{{ route('materias.index') }}" class="enlace">Ver todas las materias</a> @endif
            </x-vacio>
        @else
            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($materias as $materia)
                    <x-tarjeta-elemento :elemento="$materia">
                        <p class="mt-3 flex items-center gap-1.5 text-xs text-stone-500">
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
