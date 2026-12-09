@extends('layouts.app')

@section('titulo', 'Profesores')

@section('contenido')
    <div class="mx-auto max-w-6xl px-4 pt-8 sm:px-6">
        <header class="flex flex-col gap-5 border-b border-stone-200 pb-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="titulo-pagina">Profesores</h1>
                <p class="mt-1 text-stone-500">Fichas, calificaciones y recursos compartidos por docente.</p>
            </div>
            <form method="GET" class="w-full sm:w-90" role="search">
                <label class="relative block">
                    <span class="sr-only">Filtrar por nombre</span>
                    <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-stone-500" />
                    <input type="search" name="q" value="{{ $q }}" placeholder="Filtrar por nombre…" class="campo py-2 pr-3 pl-9">
                </label>
            </form>
        </header>

        @if ($profesores->isEmpty())
            <x-vacio icono="buscar" :titulo="$q !== '' ? 'Ningún profesor coincide con «'.$q.'»' : 'Todavía no hay profesores registrados'" class="mt-8">
                @if ($q !== '') <a href="{{ route('profesores.index') }}" class="enlace">Ver todos los profesores</a> @endif
            </x-vacio>
        @else
            <p class="mt-4 text-sm text-stone-500">{{ $profesores->total() }} {{ $profesores->total() === 1 ? 'profesor' : 'profesores' }}</p>

            <div class="mt-2 border-t border-stone-200">
                @foreach ($profesores as $profesor)
                    <x-tarjeta-elemento :elemento="$profesor">
                        @if ($profesor->materias->isNotEmpty())
                            <p class="mt-1 truncate text-sm text-stone-500">Dicta: {{ $profesor->materias->pluck('nombre')->join(', ') }}</p>
                        @endif
                    </x-tarjeta-elemento>
                @endforeach
            </div>

            {{ $profesores->links('partials.paginacion') }}
        @endif
    </div>
@endsection
