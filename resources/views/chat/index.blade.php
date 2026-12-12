@extends('layouts.app')

@section('titulo', 'Mensajes')

@section('contenido')
    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 sm:py-12">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-serif text-3xl font-semibold text-stone-900 sm:text-4xl">Mensajes</h1>
            <a href="{{ route('presencia.index') }}" class="btn-secundario"><x-icono nombre="usuarios" class="size-4" /> Usuarios en línea</a>
        </div>
        <div class="mt-6 grid items-start gap-5 md:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
            <section class="tarjeta p-5" aria-labelledby="buscar-personas">
                <h2 id="buscar-personas" class="font-serif text-xl font-semibold">Buscar personas</h2>
                <form method="GET" action="{{ route('chat.index') }}" class="mt-4 flex flex-wrap items-end gap-2" role="search">
                    <label class="min-w-0 flex-1">
                        <span class="sr-only">Nombre de usuario</span>
                        <input type="search" name="q" value="{{ $q }}" class="campo" placeholder="Nombre de usuario" maxlength="100" required>
                    </label>
                    <button class="btn-primario">Buscar</button>
                </form>
                <x-error campo="q" />
                @if ($q !== '')
                    <ul class="mt-4 divide-y divide-stone-200">
                        @forelse ($personas as $persona)
                            <li class="flex flex-wrap items-center gap-2 py-3">
                                <x-avatar :nombre="$persona->name" :foto="$persona->foto_perfil ? route('perfil.foto', $persona) : null" tamano="sm" />
                                <span class="min-w-0 flex-1 wrap-anywhere">{{ $persona->name }}</span>
                                <form method="POST" action="{{ route('chat.directo', $persona) }}">
                                    @csrf
                                    <button class="btn-secundario btn-chico" aria-label="Escribir a {{ $persona->name }}">Escribir</button>
                                </form>
                            </li>
                        @empty
                            <li class="py-3 text-sm text-stone-600">No encontramos personas con ese nombre.</li>
                        @endforelse
                    </ul>
                @endif
            </section>
            <section class="tarjeta p-5" aria-labelledby="conversaciones">
                <h2 id="conversaciones" class="font-serif text-xl font-semibold">Conversaciones</h2>
                <ul class="mt-2 divide-y divide-stone-200">
                    @forelse ($chats as $chat)
                        @php
                            $persona = $chat->interlocutor($usuario);
                            $ultimo = $chat->ultimoMensaje;
                            $vistaPrevia = match (true) {
                                $ultimo === null => 'Aún no hay mensajes',
                                in_array($ultimo->id, $ocultos, true) => 'Mensaje oculto',
                                $ultimo->texto !== null => $ultimo->texto,
                                (bool) $ultimo->gif => 'GIF',
                                default => 'Archivo adjunto',
                            };
                        @endphp
                        <li>
                            <a href="{{ route('chat.show', $chat) }}" class="flex items-center gap-3 rounded px-2 py-3 hover:bg-stone-100 hover:no-underline">
                                <x-avatar :nombre="$persona->name" :foto="$persona->foto_perfil ? route('perfil.foto', $persona) : null" tamano="sm" />
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-baseline justify-between gap-3">
                                        <span class="truncate font-semibold">{{ $persona->name }}</span>
                                        @if ($ultimo)
                                            <x-fecha :valor="$ultimo->created_at" class="shrink-0 text-xs text-stone-500" />
                                        @endif
                                    </span>
                                    <span class="block truncate text-sm text-stone-600">{{ $ultimo?->autor_id === $usuario->id ? 'Tú: ' : '' }}{{ $vistaPrevia }}</span>
                                </span>
                            </a>
                        </li>
                    @empty
                        <li class="py-4 text-sm text-stone-600">
                            Aún no tienes conversaciones. Busca a alguien por su nombre de usuario o pulsa «Mensaje» en una reseña.
                        </li>
                    @endforelse
                </ul>
                @if ($chats->hasPages())
                    <div class="mt-4">{{ $chats->links() }}</div>
                @endif
            </section>
        </div>
    </div>
@endsection
