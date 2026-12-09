@extends('errors.marco')
@section('codigo', '404')
@section('titulo', 'No encontramos esta página')
@section('mensaje', 'Puede que el enlace esté mal escrito o que el contenido se haya eliminado.')
@section('acciones')
    <a href="{{ url('/') }}" class="btn-primario"><x-icono nombre="flecha-izq" class="size-4" /> Volver al inicio</a>
    <a href="{{ route('buscar') }}" class="btn-secundario"><x-icono nombre="buscar" class="size-4" /> Buscar profesor o materia</a>
@endsection
