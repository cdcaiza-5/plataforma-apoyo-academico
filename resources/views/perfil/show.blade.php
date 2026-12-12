@extends('layouts.app')

@section('titulo', 'Mi cuenta')

@section('contenido')
    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6">
        @include('perfil.nav', ['titulo' => 'Mi cuenta'])

        <div class="mt-8 grid gap-6 lg:grid-cols-[18rem_1fr]">
            <aside class="tarjeta h-fit p-6 text-center">
                <x-avatar :nombre="$usuario->name" :foto="$usuario->foto_perfil ? route('perfil.foto', $usuario) : null" tamano="xl" class="mx-auto" />
                <p class="mt-4 text-lg font-semibold text-stone-900">{{ $usuario->name }}</p>
                <span @class(['insignia mt-1', 'bg-marca-50 text-marca-800' => ! $usuario->esAdministrador(), 'bg-amber-100 text-amber-900' => $usuario->esAdministrador()])>
                    {{ $usuario->rol->etiqueta() }}
                </span>
                <p class="mt-3 text-xs text-stone-500">Miembro desde {{ $usuario->created_at->translatedFormat('F \d\e Y') }}</p>

                @unless ($usuario->estaBloqueado())
                    {{-- Elegir el archivo ya lo sube; sin JavaScript queda el botón. --}}
                    <form method="POST" action="{{ route('perfil.foto.actualizar') }}" enctype="multipart/form-data" class="mt-4">
                        @csrf
                        @method('PUT')
                        <label class="btn-secundario btn-chico cursor-pointer has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-marca-500">
                            <x-icono nombre="subir" class="size-4" /> {{ $usuario->foto_perfil ? 'Cambiar foto' : 'Poner foto' }}
                            <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" required onchange="this.form.submit()">
                        </label>
                        <p class="ayuda">JPG, PNG o WebP, hasta 2 MB.</p>
                        <x-error campo="foto" />
                        <noscript><button class="btn-primario btn-chico mt-2">Guardar foto</button></noscript>
                    </form>
                @endunless

                <dl class="mt-6 grid grid-cols-2 gap-2 text-left">
                    @foreach ([['resenas', 'Reseñas'], ['comentarios', 'Comentarios'], ['recursos', 'Recursos'], ['favoritos', 'Favoritos']] as [$clave, $etiqueta])
                        <div class="rounded bg-stone-50 px-3 py-2.5">
                            <dt class="text-xs text-stone-500">{{ $etiqueta }}</dt>
                            <dd class="text-xl font-bold text-stone-900 tabular-nums">{{ $estadisticas[$clave] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </aside>

            @unless ($usuario->estaBloqueado())
            <div class="space-y-6">
                <section class="tarjeta p-6 sm:p-8">
                    <h2 class="titulo-seccion">Datos de la cuenta</h2>
                    <form method="POST" action="{{ route('perfil.actualizar') }}" class="mt-5 space-y-5">
                        @csrf
                        @method('PUT')
                        <div>
                            <label for="name" class="etiqueta">Nombre de usuario</label>
                            <input id="name" name="name" value="{{ old('name', $usuario->name) }}" required maxlength="40"
                                @class(['campo', 'campo-error' => $errors->has('name')])>
                            <p class="ayuda">Lo ven los demás en tus reseñas y comentarios que no sean anónimos.</p>
                            <x-error campo="name" />
                        </div>
                        <div>
                            <label for="email" class="etiqueta">Correo electrónico</label>
                            <input id="email" value="{{ $usuario->email }}" disabled class="campo cursor-not-allowed bg-stone-100 text-stone-500">
                            <p class="ayuda flex items-center gap-1"><x-icono nombre="candado" class="size-3.5" /> No se puede cambiar y nadie más lo ve.</p>
                        </div>
                        <div class="flex justify-end"><button class="btn-primario">Guardar nombre</button></div>
                    </form>
                </section>

                <section class="tarjeta p-6 sm:p-8">
                    <h2 class="titulo-seccion">Cambiar contraseña</h2>
                    <p class="mt-1 text-sm text-stone-500">Se cerrarán tus sesiones en otros dispositivos.</p>
                    <form method="POST" action="{{ route('perfil.contrasena') }}" class="mt-5 space-y-5">
                        @csrf
                        @method('PUT')
                        <div>
                            <label for="actual" class="etiqueta">Contraseña actual</label>
                            <input id="actual" type="password" name="actual" required autocomplete="current-password"
                                @class(['campo', 'campo-error' => $errors->has('actual')])>
                            <x-error campo="actual" />
                        </div>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="password" class="etiqueta">Nueva contraseña</label>
                                <input id="password" type="password" name="password" required autocomplete="new-password"
                                    @class(['campo', 'campo-error' => $errors->has('password')])>
                                <x-error campo="password" />
                            </div>
                            <div>
                                <label for="password_confirmation" class="etiqueta">Repite la nueva contraseña</label>
                                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="campo">
                            </div>
                        </div>
                        <div class="flex justify-end"><button class="btn-primario">Actualizar contraseña</button></div>
                    </form>
                </section>
            </div>
            @endunless
        </div>
    </div>
@endsection
