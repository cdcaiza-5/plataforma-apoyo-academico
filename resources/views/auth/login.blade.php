@extends('layouts.app')

@section('titulo', 'Iniciar sesión')

@section('contenido')
    <x-marco-auth>
        <h1 class="titulo-pagina">Iniciar sesión</h1>
        <p class="mt-2 text-sm text-stone-500">¿No tienes cuenta? <a href="{{ route('registro') }}" class="enlace">Crear cuenta</a></p>

        <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5" novalidate>
            @csrf
            <div>
                <label for="email" class="etiqueta">Correo electrónico</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                    @class(['campo', 'campo-error' => $errors->has('email')]) placeholder="nombre@correo.com">
                <x-error campo="email" />
            </div>
            <div>
                <label for="password" class="etiqueta">Contraseña</label>
                <input id="password" type="password" name="password" required autocomplete="current-password"
                    @class(['campo', 'campo-error' => $errors->has('password')])>
                <x-error campo="password" />
            </div>
            <button class="btn-primario w-full py-2.5">Entrar</button>
        </form>

        <p class="mt-8 flex items-start gap-2 border-t border-stone-200 pt-5 text-sm text-stone-500">
            <x-icono nombre="ojo-tachado" class="mt-0.5 size-4 shrink-0" />
            Tu correo nunca se muestra públicamente y puedes publicar reseñas de forma anónima.
        </p>
    </x-marco-auth>
@endsection
