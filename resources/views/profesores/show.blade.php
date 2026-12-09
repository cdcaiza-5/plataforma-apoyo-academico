@extends('layouts.app')

@section('titulo', $profesor->nombre)

@section('contenido')
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        <nav class="mb-4 text-sm text-stone-500" aria-label="Ruta">
            <a href="{{ route('profesores.index') }}" class="hover:text-stone-800">Profesores</a>
            <span class="mx-1.5">/</span>
            <span class="text-stone-800">{{ $profesor->nombre }}</span>
        </nav>

        @include('partials.cabecera-ficha', ['elemento' => $profesor])

        <section class="mt-10" aria-labelledby="titulo-resenas">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h2 id="titulo-resenas" class="titulo-seccion">Reseñas <span class="text-stone-400">({{ $resenas->total() }})</span></h2>
                @if ($resenas->total() > 1)
                    @include('partials.orden', ['orden' => $orden])
                @endif
            </div>

            <div class="space-y-4">
                @include('partials.novedades')

                @forelse ($resenas as $resena)
                    @include('partials.resena', ['resena' => $resena, 'favoritas' => $favoritas])
                @empty
                    <x-vacio icono="estrella" titulo="Este profesor todavía no tiene reseñas">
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
