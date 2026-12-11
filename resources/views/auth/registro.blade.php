@extends('layouts.app')

@section('titulo', 'Crear cuenta')

@section('contenido')
    <x-marco-auth>
        <h1 class="titulo-pagina">Crear cuenta de estudiante</h1>
        <p class="mt-2 text-sm text-stone-500">¿Ya tienes cuenta? <a href="{{ route('login') }}" class="enlace">Inicia sesión</a></p>

        <form method="POST" action="{{ route('registro') }}" class="mt-8 space-y-5" novalidate>
            @csrf
            <div>
                <label for="name" class="etiqueta">Nombre de usuario</label>
                <input id="name" name="name" value="{{ old('name') }}" required autofocus autocomplete="username" maxlength="40"
                    @class(['campo', 'campo-error' => $errors->has('name')]) placeholder="p. ej. ana.torres">
                <p class="ayuda">Es lo único que verán los demás. Letras, números, puntos y guiones; sin espacios.</p>
                <x-error campo="name" />
            </div>
            <div>
                <label for="email" class="etiqueta">Correo electrónico</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                    @class(['campo', 'campo-error' => $errors->has('email')]) placeholder="tu.correo@ejemplo.com">
                <p class="ayuda">Identifica tu cuenta y no se puede cambiar. Nunca se muestra públicamente.</p>
                <x-error campo="email" />
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="password" class="etiqueta">Contraseña</label>
                    <input id="password" type="password" name="password" required autocomplete="new-password"
                        @class(['campo', 'campo-error' => $errors->has('password')])>
                    <x-error campo="password" />
                </div>
                <div>
                    <label for="password_confirmation" class="etiqueta">Repite la contraseña</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="campo">
                </div>
            </div>
            <p class="ayuda -mt-2">Mínimo 8 caracteres, con al menos una letra y un número.</p>
            <button class="btn-primario w-full py-2.5">Enviar código de verificación</button>
        </form>

        <p class="mt-8 flex items-start gap-2 border-t border-stone-200 pt-5 text-sm text-stone-500">
            <x-icono nombre="ojo-tachado" class="mt-0.5 size-4 shrink-0" />
            Tu correo nunca se muestra públicamente y puedes publicar reseñas de forma anónima.
        </p>
    </x-marco-auth>
@endsection
