@extends('errors.marco')
@section('codigo', '419')
@section('titulo', 'La página expiró')
@section('mensaje', 'El formulario estuvo abierto demasiado tiempo. Vuelve atrás, recarga la página e inténtalo de nuevo.')
@section('acciones')
    <a href="{{ url()->previous() }}" class="btn-primario"><x-icono nombre="flecha-izq" class="size-4" /> Volver</a>
@endsection
