@extends('layouts.app')

@section('titulo', 'Iniciar sesión')

@section('contenido')
    <x-marco-auth titulo-panel="Hola de nuevo" texto-panel="Inicia sesión para publicar reseñas, comentar, reaccionar y guardar tus favoritos.">
        <h1 class="text-2xl font-bold tracking-tight text-stone-900">Iniciar sesión</h1>
        <p class="mt-1 text-sm text-stone-500">¿No tienes cuenta? <a href="{{ route('registro') }}" class="enlace">Regístrate</a></p>

        <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5" novalidate>
            @csrf
            <div>
                <label for="email" class="etiqueta">Correo electrónico</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                    @class(['campo', 'campo-error' => $errors->has('email')]) placeholder="tu.correo@ejemplo.com">
                <x-error campo="email" />
            </div>
            <div>
                <label for="password" class="etiqueta">Contraseña</label>
                <input id="password" type="password" name="password" required autocomplete="current-password"
                    @class(['campo', 'campo-error' => $errors->has('password')])>
                <x-error campo="password" />
            </div>
            <button class="btn-primario w-full py-3">Entrar</button>
        </form>

        <p class="mt-8 flex items-start gap-2 rounded-xl bg-stone-50 p-3 text-xs text-stone-500">
            <x-icono nombre="candado" class="mt-px size-4 text-stone-400" />
            Al entrar recibes un token JWT firmado, guardado en una cookie que JavaScript no puede leer. Expira en {{ config('jwt.ttl') }} minutos.
        </p>
    </x-marco-auth>
@endsection
