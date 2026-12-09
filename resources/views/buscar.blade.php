@extends('layouts.app')

@section('titulo', $q !== '' ? "Resultados para «{$q}»" : 'Buscar')

@section('contenido')
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
        <form action="{{ route('buscar') }}" method="GET" class="flex max-w-2xl gap-2" role="search">
            <label class="relative flex-1">
                <span class="sr-only">Buscar por nombre</span>
                <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-stone-400" />
                <input type="search" name="q" value="{{ $q }}" autofocus placeholder="Nombre del profesor o de la materia" class="campo py-3 pl-11 text-base">
            </label>
            <button class="btn-primario">Buscar</button>
        </form>

        @if ($q === '')
            <x-vacio icono="buscar" titulo="Escribe un nombre para buscar" class="mt-8">La búsqueda encuentra coincidencias en el nombre, sin importar mayúsculas ni tildes.</x-vacio>
        @elseif ($profesores->isEmpty() && $materias->isEmpty())
            <x-vacio icono="buscar" :titulo="'No encontramos resultados para «'.$q.'»'" class="mt-8">
                Revisa la ortografía o prueba con una parte del nombre. También puedes recorrer los
                <a href="{{ route('profesores.index') }}" class="enlace">profesores</a> o las <a href="{{ route('materias.index') }}" class="enlace">materias</a>.
            </x-vacio>
        @else
            <p class="mt-6 text-sm text-stone-500">
                {{ $profesores->count() + $materias->count() }} resultado(s) para <span class="font-semibold text-stone-800">«{{ $q }}»</span>
            </p>

            @if ($profesores->isNotEmpty())
                <h2 class="titulo-seccion mt-8 mb-3">Profesores <span class="font-sans text-base font-normal text-stone-400">({{ $profesores->count() }})</span></h2>
                <div class="border-t border-stone-200">
                    @foreach ($profesores as $profesor)
                        <x-tarjeta-elemento :elemento="$profesor" />
                    @endforeach
                </div>
            @endif

            @if ($materias->isNotEmpty())
                <h2 class="titulo-seccion mt-10 mb-3">Materias <span class="font-sans text-base font-normal text-stone-400">({{ $materias->count() }})</span></h2>
                <div class="border-t border-stone-200">
                    @foreach ($materias as $materia)
                        <x-tarjeta-elemento :elemento="$materia" />
                    @endforeach
                </div>
            @endif
        @endif
    </div>
@endsection
