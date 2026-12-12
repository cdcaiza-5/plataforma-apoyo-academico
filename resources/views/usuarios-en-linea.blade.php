@extends('layouts.app')

@section('titulo', 'Usuarios en línea')

@section('contenido')
    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 sm:py-12">
        <h1 class="titulo-pagina">Usuarios en línea</h1>
        <p class="mt-2 text-sm text-stone-600">Personas con actividad reciente en la plataforma.</p>

        <section class="mt-6" data-directorio-presencia aria-label="Usuarios conectados">
            <ul class="tarjeta divide-y divide-stone-200">
                @forelse ($usuarios as $persona)
                    <li class="flex flex-wrap items-center gap-3 px-4 py-3">
                        <x-avatar :nombre="$persona->name" :foto="$persona->foto_perfil ? route('perfil.foto', $persona) : null" />
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold wrap-anywhere">{{ $persona->name }} @if ($persona->id === auth()->id()) <span class="text-sm font-normal text-stone-600">(tú)</span> @endif</p>
                            <span class="text-xs font-medium text-marca-700">● En línea</span>
                        </div>
                        @if ($persona->id !== auth()->id())
                            <form method="POST" action="{{ route('chat.directo', $persona) }}">
                                @csrf
                                <button class="btn-secundario btn-chico" aria-label="Chatear con {{ $persona->name }}">Chatear</button>
                            </form>
                        @endif
                    </li>
                @empty
                    <li class="px-4 py-3 text-sm text-stone-600">No hay usuarios conectados en esta página.</li>
                @endforelse
            </ul>
            {{ $usuarios->links('partials.paginacion') }}
        </section>
    </div>
@endsection
