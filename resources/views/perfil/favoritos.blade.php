@extends('layouts.app')

@section('titulo', 'Mis favoritos')

@section('contenido')
    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6">
        @include('perfil.nav', ['titulo' => 'Mis favoritos', 'subtitulo' => 'Reseñas y recursos que guardaste para consultar después.'])

        @if ($favoritos->isEmpty())
            <x-vacio icono="marcador" titulo="No tienes favoritos todavía" class="mt-6">
                Usa el botón <span class="font-semibold">Guardar</span> en una reseña o un recurso para encontrarlo aquí.
            </x-vacio>
        @else
            <ul class="mt-6 grid gap-4 md:grid-cols-2">
                @foreach ($favoritos as $favorito)
                    <li class="tarjeta flex flex-col p-5">
                        @if ($favorito->resena)
                            @php $resena = $favorito->resena; $objetivo = $resena->objetivo(); @endphp
                            <p class="flex items-center gap-2 text-xs font-semibold text-amber-700"><x-icono nombre="estrella" class="size-3.5" /> Reseña</p>
                            <a href="{{ $objetivo->urlFicha() }}#resena-{{ $resena->id }}" class="mt-2 font-semibold text-stone-900 hover:text-marca-800">{{ $objetivo->nombre }}</a>
                            <p class="mt-1 flex items-center gap-2 text-xs text-stone-500">
                                <x-estrellas :valor="$resena->calificacion" tamano="sm" /> {{ $resena->nombreAutorPublico() }}
                            </p>
                            <p class="mt-2 line-clamp-3 flex-1 text-sm text-stone-600">{{ $resena->texto ?? 'Solo puntuación' }}</p>
                        @else
                            @php $recurso = $favorito->recurso; @endphp
                            <p class="flex items-center gap-2 text-xs font-semibold text-violet-700"><x-icono nombre="carpeta" class="size-3.5" /> Recurso</p>
                            <a href="{{ route('recursos.show', $recurso) }}" class="mt-2 font-semibold text-stone-900 hover:text-marca-800">{{ $recurso->titulo }}</a>
                            <p class="mt-1 text-xs text-stone-500">{{ $recurso->materia->nombre }} · {{ $recurso->archivos_count }} {{ $recurso->archivos_count === 1 ? 'archivo' : 'archivos' }}</p>
                            <p class="mt-2 line-clamp-3 flex-1 text-sm text-stone-600">{{ $recurso->descripcion }}</p>
                        @endif

                        <div class="mt-4 flex items-center justify-between border-t border-stone-100 pt-3">
                            <span class="text-xs text-stone-400">Guardado <x-fecha :valor="$favorito->created_at" /></span>
                            <form method="POST" action="{{ route('favoritos.destroy', $favorito) }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn-fantasma btn-chico text-stone-500 hover:text-rose-700"><x-icono nombre="x" class="size-3.5" /> Quitar</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
