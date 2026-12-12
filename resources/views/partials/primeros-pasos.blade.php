{{-- Bienvenida de una cuenta de estudiante. Requiere: $pasos (PerfilService::primerosPasos) --}}
@php
    $guia = [
        'resena' => ['Escribe tu primera reseña', 'Elige un profesor o una materia y califícalo de 1 a 5. El texto es opcional y puedes publicarla de forma anónima.', route('resenas.create'), 'Escribir reseña'],
        'interaccion' => ['Reacciona o comenta', 'Abre la ficha de un profesor o una materia y responde a lo que contaron otros estudiantes.', route('materias.semestres'), 'Explorar materias'],
        'favorito' => ['Guarda un favorito', 'Con «Guardar» en una reseña o un recurso lo encuentras después en Favoritos.', route('profesores.index'), 'Ver profesores'],
        'foto' => ['Pon tu foto de perfil', 'JPG, PNG o WebP de hasta 2 MB. Se muestra junto a tu nombre.', route('perfil'), 'Ir a Mi cuenta'],
    ];
    $hechos = count(array_filter($pasos));
@endphp

<section class="border-y border-stone-200 py-6" aria-labelledby="primeros-pasos-titulo">
    <header class="flex flex-wrap items-end justify-between gap-x-6 gap-y-2">
        <div>
            <h2 id="primeros-pasos-titulo" class="titulo-seccion">Primeros pasos</h2>
            <p class="mt-1 text-sm text-stone-500">Hola, {{ auth()->user()->name }}. Cuatro cosas para empezar a usar la plataforma.</p>
        </div>
        <p class="text-sm text-stone-600"><span class="font-semibold text-stone-900">{{ $hechos }} de {{ count($pasos) }}</span> hechos</p>
    </header>
    <div class="mt-3 h-1 bg-stone-200" aria-hidden="true">
        <div class="h-1 bg-marca-700" style="width: {{ round($hechos * 100 / count($pasos)) }}%"></div>
    </div>

    <ol class="mt-5 grid gap-x-8 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($guia as $clave => [$titulo, $texto, $url, $accion])
            <li class="border-t border-stone-200 py-4 lg:border-t-0">
                <p class="flex items-center gap-2.5 font-semibold text-stone-900">
                    @if ($pasos[$clave])
                        <span class="inline-flex size-6 shrink-0 items-center justify-center rounded bg-marca-700 text-white">
                            <x-icono nombre="check" class="size-4" />
                        </span>
                        <span class="sr-only">Hecho:</span>
                    @else
                        <span class="inline-flex size-6 shrink-0 items-center justify-center rounded border border-stone-300 bg-white text-xs text-stone-600">{{ $loop->iteration }}</span>
                    @endif
                    {{ $titulo }}
                </p>
                <p class="mt-2 text-sm leading-relaxed text-stone-600">{{ $texto }}</p>
                @unless ($pasos[$clave])
                    <a href="{{ $url }}" class="enlace mt-2 inline-block text-sm">{{ $accion }} →</a>
                @endunless
            </li>
        @endforeach
    </ol>

    <footer class="mt-1 flex flex-wrap items-center justify-between gap-3 border-t border-stone-200 pt-4 text-sm text-stone-600">
        <p>Antes de publicar, lee las <a href="{{ route('normas') }}" class="enlace">normas de la comunidad</a>.</p>
        <form method="POST" action="{{ route('perfil.bienvenida.ocultar') }}">
            @csrf
            @method('DELETE')
            <button class="btn-fantasma btn-chico">Ocultar primeros pasos</button>
        </form>
    </footer>
</section>
