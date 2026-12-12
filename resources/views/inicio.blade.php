@extends('layouts.app')

@section('contenido')
    {{-- Portada compacta: título, búsqueda y acceso directo a los catálogos.
         Con «Primeros pasos», la tarjeta ocupa la columna derecha; en el teléfono va después del buscador. --}}
    <section class="border-b border-stone-200 bg-white">
        <div @class([
            'mx-auto max-w-6xl px-4 py-8 sm:px-6',
            'flex flex-col lg:grid lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-x-12' => $primerosPasos,
        ])>
            <h1 class="max-w-22ch lg:col-span-2 font-serif text-3xl leading-[1.12] font-semibold tracking-tight text-balance text-stone-900 sm:text-4xl">
                Lo que dicen los estudiantes sobre tus profesores y materias.
            </h1>

            <div @class(['contents lg:block' => $primerosPasos])>
                <form action="{{ route('buscar') }}" method="GET" class="mt-5 flex max-w-2xl flex-col gap-2 sm:flex-row" role="search">
                    <label class="relative flex-1">
                        <span class="sr-only">Buscar por nombre o código</span>
                        <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-stone-500" />
                        <input type="search" name="q" required placeholder="Nombre de un profesor o materia (p. ej. COMPA0G16)"
                            class="campo py-3 pr-3 pl-11 text-base">
                    </label>
                    <button class="btn-primario py-3 text-base">Buscar</button>
                </form>

                <nav class="mt-5 grid max-w-2xl gap-3 max-lg:order-1 sm:grid-cols-2" aria-label="Catálogo de Software">
                    <a href="{{ route('materias.index') }}" class="tarjeta block p-4 hover:border-marca-600 hover:no-underline">
                        <span class="block font-semibold text-stone-900">Todas las materias</span>
                        <span class="text-sm text-stone-600">Busca por nombre o código.</span>
                    </a>
                    <a href="{{ route('materias.semestres') }}" class="tarjeta block p-4 hover:border-marca-600 hover:no-underline">
                        <span class="block font-semibold text-stone-900">Materias por semestre</span>
                        <span class="text-sm text-stone-600">Explora los ocho semestres de Software.</span>
                    </a>
                </nav>
                <p class="mt-4 flex flex-wrap gap-x-2 gap-y-1 text-sm text-stone-500 max-lg:order-1">
                    <a href="{{ route('profesores.index') }}" class="enlace">Ver todos los profesores</a>
                    <span aria-hidden="true">·</span>
                    <a href="{{ route('materias.malla') }}" class="enlace">Malla de Software</a>
                    @if (auth()->user()?->esAdministrador())
                        <span aria-hidden="true">·</span>
                        <a href="{{ route('admin.materias.create') }}" class="enlace">Registrar materia</a>
                    @endif
                    <span aria-hidden="true">·</span>
                    <span>{{ $totales['profesores'] }} profesores, {{ $totales['materias'] }} materias, {{ $totales['resenas'] }} reseñas y {{ $totales['recursos'] }} recursos publicados</span>
                </p>
            </div>

            @if ($primerosPasos)
                @include('partials.primeros-pasos', ['pasos' => $primerosPasos])
            @endif
        </div>
    </section>

    <div class="mx-auto flex max-w-6xl flex-col gap-12 px-4 pt-12 pb-16 sm:px-6">
        {{-- Mejor valorados: dos rankings con filas --}}
        <section class="grid gap-12 lg:grid-cols-2" aria-label="Mejor valorados">
            <div>
                <header class="mb-5 flex items-end justify-between gap-4">
                    <div>
                        <h2 class="titulo-seccion">Profesores mejor valorados</h2>
                        <p class="mt-1 text-sm text-stone-500">Promedio de las reseñas publicadas.</p>
                    </div>
                    <a href="{{ route('profesores.index') }}" class="enlace shrink-0 text-sm">Ver todos →</a>
                </header>
                @if ($mejoresProfesores->isEmpty())
                    <x-vacio icono="usuarios" titulo="Todavía no hay profesores calificados" />
                @else
                    <ol class="border-t border-stone-200">
                        @foreach ($mejoresProfesores as $profesor)
                            <li><x-tarjeta-elemento :elemento="$profesor" :rango="$loop->index + 1" /></li>
                        @endforeach
                    </ol>
                @endif
            </div>

            <div>
                <header class="mb-5 flex items-end justify-between gap-4">
                    <div>
                        <h2 class="titulo-seccion">Materias mejor valoradas</h2>
                        <p class="mt-1 text-sm text-stone-500">Código, promedio y número de reseñas.</p>
                    </div>
                    <a href="{{ route('materias.index') }}" class="enlace shrink-0 text-sm">Ver todas →</a>
                </header>
                @if ($mejoresMaterias->isEmpty())
                    <x-vacio icono="libro" titulo="Todavía no hay materias calificadas" />
                @else
                    <ol class="border-t border-stone-200">
                        @foreach ($mejoresMaterias as $materia)
                            <li><x-tarjeta-elemento :elemento="$materia" :rango="$loop->index + 1" /></li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </section>

        {{-- Reseñas recientes: lista en dos columnas --}}
        <section aria-labelledby="recientes-titulo">
            <header class="mb-5">
                <h2 id="recientes-titulo" class="titulo-seccion">Reseñas recientes</h2>
                <p class="mt-1 text-sm text-stone-500">Lo último que compartieron los estudiantes.</p>
            </header>
            @if ($recientes->isEmpty())
                <x-vacio icono="comentario" titulo="Aún no hay reseñas">Sé la primera persona en compartir su experiencia.</x-vacio>
            @else
                <ul class="grid gap-x-8 md:grid-cols-2">
                    @foreach ($recientes as $resena)
                        @php $objetivo = $resena->objetivo(); @endphp
                        <li class="border-t border-stone-200 py-4">
                            <a href="{{ $objetivo?->urlFicha() }}#resena-{{ $resena->id }}" class="group block hover:no-underline">
                                <p class="flex items-center gap-2">
                                    <x-avatar :nombre="$resena->nombreAutorPublico()" :anonimo="$resena->anonima" tamano="sm" />
                                    <span class="truncate text-sm font-semibold text-stone-900 group-hover:text-marca-800">{{ $resena->nombreAutorPublico() }}</span>
                                    <x-estrellas :valor="$resena->calificacion" tamano="sm" class="ml-auto" />
                                    <x-fecha :valor="$resena->created_at" class="shrink-0 text-sm text-stone-500" />
                                </p>
                                @if ($resena->texto !== null)
                                    <p class="mt-3 line-clamp-2 text-[15px] leading-relaxed text-stone-700">{{ $resena->texto }}</p>
                                @endif
                                <p class="mt-3 text-sm text-stone-500">
                                    sobre <span class="text-marca-700 underline decoration-marca-300 underline-offset-4">{{ $objetivo?->nombre }}</span>
                                </p>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Invitación: una fila entre dos líneas, sin caja --}}
        @guest
            <section class="flex flex-col gap-5 border-y border-stone-200 py-6 sm:flex-row sm:items-center sm:justify-between" aria-labelledby="invitacion-titulo">
                <div>
                    <h2 id="invitacion-titulo" class="font-serif text-xl font-semibold text-stone-900">¿Ya cursaste alguna materia?</h2>
                    <p class="mt-1 text-sm text-stone-500">Crea tu cuenta para publicar reseñas (también anónimas), comentar y compartir material de estudio.</p>
                </div>
                <a href="{{ route('registro') }}" class="btn-primario shrink-0">Crear cuenta</a>
            </section>
        @endguest
    </div>
@endsection
