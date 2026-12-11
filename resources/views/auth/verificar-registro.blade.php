@extends('layouts.app')

@section('titulo', 'Verificar correo')

@section('contenido')
    <x-marco-auth>
        <h1 class="titulo-pagina">Verifica tu correo</h1>
        <p class="mt-2 text-sm text-stone-600">Ingresa el código de seis dígitos que recibiste. Vence en 10 minutos.</p>

        <form method="POST" action="{{ route('registro.codigo') }}" class="mt-6 space-y-4">
            @csrf
            <label for="codigo" class="etiqueta">Código de verificación</label>
            <input id="codigo" name="codigo" class="campo" inputmode="numeric" autocomplete="one-time-code"
                maxlength="6" pattern="[0-9]{6}" required autofocus>
            <x-error campo="codigo" />
            <button class="btn-primario w-full py-2.5">Verificar y crear cuenta</button>
        </form>

        <a href="{{ route('registro') }}" class="enlace mt-5 inline-block">Volver al registro para solicitar otro código</a>
    </x-marco-auth>
@endsection
