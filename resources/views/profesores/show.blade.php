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
                @if ($resenas->total() > 1)
                    @include('partials.orden', ['orden' => $orden])
                @endif
            </div>

            <div>
                @include('partials.novedades')

                @forelse ($resenas as $resena)
                    @include('partials.resena', ['resena' => $resena, 'favoritas' => $favoritas])
                @empty
                    <x-vacio icono="estrella" titulo="Este profesor todavía no tiene reseñas" class="mt-6">
                        @if ($profesor->activo)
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
