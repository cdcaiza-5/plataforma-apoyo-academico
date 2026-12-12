@extends('layouts.app')

@section('titulo', 'Conversación con '.$otraPersona->name)

@section('contenido')
    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 sm:py-12">
        <a href="{{ route('chat.index') }}" class="enlace inline-flex items-center gap-2">
            <x-icono nombre="flecha-izq" class="size-4" /> Mensajes
        </a>
        <div class="tarjeta mt-4 overflow-hidden">
            <header class="flex flex-wrap items-center gap-3 border-b border-stone-200 p-4 sm:px-6">
                <x-avatar :nombre="$otraPersona->name" :foto="$otraPersona->foto_perfil ? route('perfil.foto', $otraPersona) : null" />
                <h1 class="min-w-0 font-serif text-2xl font-semibold wrap-anywhere">{{ $otraPersona->name }}</h1>
                <form method="POST" action="{{ route('chat.bloqueo', $chat) }}" class="sm:ml-auto">
                    @csrf
                    @method($bloqueoPersonal ? 'DELETE' : 'PUT')
                    <button class="btn-secundario btn-chico">{{ $bloqueoPersonal ? 'Desbloquear contacto' : 'Bloquear contacto' }}</button>
                </form>
            </header>

            @if ($chat->origen !== 'directo')
                <aside class="border-b border-stone-200 bg-stone-50 px-4 py-3 text-sm sm:px-6" aria-label="Publicación de origen">
                    <p class="font-semibold text-stone-800">Publicación de origen</p>
                    @if ($chat->resena && ! $chat->resena->anonima)
                        @php $objetivo = $chat->resena->objetivo(); @endphp
                        <a class="enlace" href="{{ route('resenas.show', $chat->resena) }}">Reseña sobre {{ $objetivo->nombre }}</a>
                        @if ($chat->resena->texto !== null)
                            <p class="mt-1 wrap-anywhere text-stone-700">{{ \Illuminate\Support\Str::limit($chat->resena->texto, 200) }}</p>
                        @endif
                    @elseif ($chat->recurso)
                        <a class="enlace wrap-anywhere" href="{{ route('recursos.show', $chat->recurso) }}">{{ $chat->recurso->titulo }}</a>
                    @else
                        <p class="text-stone-600">La publicación ya no está disponible.</p>
                    @endif
                </aside>
            @endif

            <section class="p-4 sm:p-6" data-chat-historial aria-label="Historial de mensajes">
                @if ($mensajes->hasPages())
                    <nav class="mb-4 flex flex-wrap gap-2" aria-label="Páginas de mensajes">
                        @if ($mensajes->nextPageUrl())
                            <a class="btn-secundario btn-chico" href="{{ $mensajes->nextPageUrl() }}">Más antiguos</a>
                        @endif
                        @if ($mensajes->previousPageUrl())
                            <a class="btn-secundario btn-chico" href="{{ $mensajes->previousPageUrl() }}">Más recientes</a>
                        @endif
                    </nav>
                @endif
                <ol class="grid gap-3" aria-live="polite">
                    @forelse ($mensajes->getCollection()->reverse() as $mensaje)
                        @php $propio = $mensaje->autor_id === $usuario->id; @endphp
                        <li data-mensaje="{{ $mensaje->id }}" @class([
                            'w-fit max-w-[92%] rounded-xl border px-4 py-2.5 sm:max-w-[80%]',
                            'ml-auto border-marca-200 bg-marca-50' => $propio,
                            'border-stone-200 bg-stone-50' => ! $propio,
                        ])>
                            <p class="text-xs font-semibold wrap-anywhere text-stone-600">
                                {{ $propio ? 'Tú' : $otraPersona->name }} · <x-fecha :valor="$mensaje->created_at" />
                            </p>
                            @if ($reportados->get($mensaje->id) === true)
                                <details class="mt-1">
                                    <summary class="cursor-pointer text-sm text-stone-500">
                                        <x-icono nombre="ojo-tachado" class="inline size-4 align-text-bottom" />
                                        Ocultaste este mensaje al reportarlo · <span class="enlace">Ver</span>
                                    </summary>
                                    @include('chat.contenido')
                                </details>
                            @else
                                @include('chat.contenido')
                            @endif
                            @if ($reportados->has($mensaje->id))
                                @unless ($reportados->get($mensaje->id))
                                    <p class="mt-1 text-xs text-stone-500">Reportaste este mensaje.</p>
                                @endunless
                            @elseif (! $propio)
                                @include('partials.reportar', ['tipo' => 'mensaje', 'id' => $mensaje->id])
                            @endif
                        </li>
                    @empty
                        <li class="text-sm text-stone-600">Aún no hay mensajes.</li>
                    @endforelse
                </ol>
            </section>

            @if ($puedeEnviar)
            <form action="{{ route('chat.enviar', $chat) }}" method="POST" enctype="multipart/form-data" class="grid gap-3 border-t border-stone-200 p-4 sm:p-6"
                data-archivos data-extensiones="pdf,jpg,jpeg,png,webp,gif">
                @csrf
                <label for="texto" class="sr-only">Mensaje</label>
                <textarea name="texto" id="texto" rows="2" maxlength="2000" class="campo" placeholder="Escribe un mensaje…">{{ old('texto') }}</textarea>
                <x-error campo="texto" />
                {{-- app.js lista aquí los archivos elegidos y marca los que no se aceptan. --}}
                <ul data-lista class="grid gap-1.5 empty:hidden"></ul>
                <div class="flex items-center justify-between gap-3">
                    <label class="btn-fantasma btn-chico cursor-pointer has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-marca-500"
                        title="Fotos, PDF o GIF: hasta 5 archivos de 10 MB">
                        <x-icono nombre="clip" class="size-4" /> Adjuntar
                        <input type="file" name="archivos[]" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.gif" class="sr-only">
                    </label>
                    <button class="btn-primario">Enviar</button>
                </div>
                <x-error campo="archivos" />
                @foreach ($errors->get('archivos.*') as $mensajesError)
                    @foreach ($mensajesError as $mensajeError)
                        <p class="text-sm text-rose-700">{{ $mensajeError }}</p>
                    @endforeach
                @endforeach
                <x-error campo="gif" />
            </form>
            @else
                <p class="border-t border-stone-200 px-4 py-3 text-sm text-stone-600">
                    {{ $bloqueoPersonal ? 'Bloqueaste a este contacto.' : 'La comunicación con esta cuenta está bloqueada.' }}
                </p>
            @endif
        </div>
    </div>
@endsection

@if ($mensajes->currentPage() === 1)
    @include('chat.tiempo-real')
@endif
