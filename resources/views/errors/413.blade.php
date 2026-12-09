@extends('errors.marco')
@section('codigo', '413')
@section('titulo', 'Los archivos son demasiado grandes')
@section('mensaje', 'Cada archivo puede pesar como máximo 10 MB y se admiten hasta 5 por publicación. Reduce el tamaño e inténtalo otra vez.')
@section('acciones')
    <a href="{{ url()->previous() }}" class="btn-primario"><x-icono nombre="flecha-izq" class="size-4" /> Volver al formulario</a>
@endsection
