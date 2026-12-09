@extends('layouts.app')

@section('titulo', 'Profesores')

@section('contenido')
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-stone-900">Profesores</h1>
                <p class="mt-1 text-stone-500">Consulta la ficha de cada docente y lo que opinan los estudiantes.</p>
            </div>
            <form method="GET" class="flex w-full gap-2 sm:w-96" role="search">
                <label class="relative flex-1">
                    <span class="sr-only">Buscar profesor</span>
                    <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-stone-400" />
                    <input type="search" name="q" value="{{ $q }}" placeholder="Buscar por nombre…" class="campo pl-9">
                </label>
                <button class="btn-secundario">Buscar</button>
            </form>
        </div>

        @if ($profesores->isEmpty())
            <x-vacio icono="buscar" :titulo="$q !== '' ? 'Ningún profesor coincide con «'.$q.'»' : 'Todavía no hay profesores registrados'" class="mt-8">
                @if ($q !== '') <a href="{{ route('profesores.index') }}" class="enlace">Ver todos los profesores</a> @endif
            </x-vacio>
        @else
            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($profesores as $profesor)
                    <x-tarjeta-elemento :elemento="$profesor">
                        @if ($profesor->materias->isNotEmpty())
                            <p class="mt-3 line-clamp-1 text-xs text-stone-500">
                                <span class="font-medium text-stone-600">Dicta:</span> {{ $profesor->materias->pluck('nombre')->join(', ') }}
                            </p>
                        @endif
                    </x-tarjeta-elemento>
                @endforeach
            </div>
            {{ $profesores->links('partials.paginacion') }}
        @endif
    </div>
@endsection
