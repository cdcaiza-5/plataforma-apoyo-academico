{{-- Bienvenida de una cuenta de estudiante, junto al buscador del inicio. Requiere: $pasos (PerfilService::primerosPasos) --}}
@php
    $guia = [
        'resena' => ['Escribe tu primera reseña', 'Bastan las estrellas, y puede ser anónima.', route('resenas.create')],
        'interaccion' => ['Reacciona o comenta una reseña', null, route('materias.semestres')],
        'favorito' => ['Guarda una reseña o un recurso', 'Lo encuentras después en Favoritos.', route('profesores.index')],
        'foto' => ['Pon tu foto de perfil', null, route('perfil')],
    ];
    $hechos = count(array_filter($pasos));
@endphp

<aside class="tarjeta mt-5 p-5 lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:mt-0 lg:self-start" aria-labelledby="primeros-pasos-titulo">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h2 id="primeros-pasos-titulo" class="font-serif text-lg font-semibold text-stone-900">Primeros pasos</h2>
            <p class="text-sm text-stone-500"><span class="font-semibold text-stone-900">{{ $hechos }} de {{ count($pasos) }}</span> hechos</p>
        </div>
        <form method="POST" action="{{ route('perfil.bienvenida.ocultar') }}">
            @csrf
            @method('DELETE')
            <button class="btn-fantasma -mt-1.5 -mr-2.5 p-2.5" title="Ocultar primeros pasos" aria-label="Ocultar primeros pasos">
                <x-icono nombre="x" class="size-4" />
            </button>
        </form>
    </div>
    <div class="mt-3 h-1 bg-stone-200" aria-hidden="true">
        <div class="h-1 bg-marca-700" style="width: {{ round($hechos * 100 / count($pasos)) }}%"></div>
    </div>

    <ol class="mt-2 divide-y divide-stone-200">
        @foreach ($guia as $clave => [$titulo, $ayuda, $url])
            <li class="flex items-start gap-3 py-2.5" data-paso="{{ $clave }}" data-hecho="{{ $pasos[$clave] ? '1' : '0' }}">
                @if ($pasos[$clave])
                    <span class="mt-px inline-flex size-5 shrink-0 items-center justify-center rounded bg-marca-700 text-white">
                        <x-icono nombre="check" class="size-3.5" />
                    </span>
                    <p class="text-sm text-stone-500"><span class="sr-only">Hecho: </span>{{ $titulo }}</p>
                @else
                    <span class="mt-px inline-flex size-5 shrink-0 items-center justify-center rounded border border-stone-300 text-xs text-stone-600">{{ $loop->iteration }}</span>
                    <div class="min-w-0">
                        <a href="{{ $url }}" class="enlace text-sm">{{ $titulo }}</a>
                        @if ($ayuda)
                            <p class="text-xs text-stone-500">{{ $ayuda }}</p>
                        @endif
                    </div>
                @endif
            </li>
        @endforeach
    </ol>

    <p class="mt-1 border-t border-stone-200 pt-3 text-xs text-stone-500">
        Antes de publicar, lee las <a href="{{ route('normas') }}" class="enlace">normas de la comunidad</a>.
    </p>
</aside>
