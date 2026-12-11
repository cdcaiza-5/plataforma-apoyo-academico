@extends('layouts.app')

@php $objetivo = $resena->objetivo(); @endphp
@section('titulo', 'Reseña sobre '.$objetivo->nombre)

@section('contenido')
    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6">
        <a href="{{ $objetivo->urlFicha() }}" class="enlace inline-flex items-center gap-2">
            <x-icono nombre="flecha-izq" class="size-4" /> Volver a la ficha
        </a>
        <h1 class="mt-4 font-serif text-3xl font-semibold">Reseña sobre {{ $objetivo->nombre }}</h1>
        @include('partials.resena', ['mostrarObjetivo' => false])
    </div>
    @include('partials.tiempo-real', ['canal' => $objetivo->canal()])
@endsection
