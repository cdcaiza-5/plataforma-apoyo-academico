@extends('layouts.app')

@section('contenido')
    {{-- Portada --}}
    <section class="relative -mt-px overflow-hidden bg-marca-950 text-white">
        <div class="pointer-events-none absolute inset-0 opacity-40"
            style="background-image: radial-gradient(circle at 15% 20%, rgb(70 187 128 / .45), transparent 40%), radial-gradient(circle at 85% 0%, rgb(251 191 36 / .25), transparent 35%), radial-gradient(circle at 70% 90%, rgb(35 160 100 / .35), transparent 40%);"></div>
        <div class="pointer-events-none absolute inset-0 opacity-[.07]"
            style="background-image: linear-gradient(to right, white 1px, transparent 1px), linear-gradient(to bottom, white 1px, transparent 1px); background-size: 44px 44px;"></div>

        <div class="relative mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20 lg:py-24">
            <p class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-medium text-marca-100 backdrop-blur">
                <x-icono nombre="birrete" class="size-3.5" /> Hecho por y para estudiantes
            </p>
            <h1 class="mt-5 max-w-3xl text-4xl font-bold tracking-tight text-balance sm:text-5xl">
                Elige tus materias con la experiencia de quienes ya las cursaron.
            </h1>
            <p class="mt-4 max-w-2xl text-base text-marca-100/90 sm:text-lg">
                Consulta reseñas de profesores y materias, califica tu experiencia y comparte material de estudio con tus compañeros.
            </p>

            <form action="{{ route('buscar') }}" method="GET" class="mt-8 flex max-w-2xl flex-col gap-2 rounded-2xl bg-white p-2 shadow-elevada sm:flex-row" role="search">
                <label class="relative flex-1">
                    <span class="sr-only">Buscar por nombre</span>
                    <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-stone-400" />
                    <input type="search" name="q" required placeholder="Busca un profesor o una materia por su nombre…"
                        class="w-full rounded-xl border-0 bg-transparent py-3 pr-3 pl-11 text-base text-stone-900 placeholder:text-stone-400 focus:ring-0 focus:outline-none">
                </label>
                <button class="btn-primario py-3 text-base">Buscar</button>
            </form>

            <dl class="mt-10 grid max-w-2xl grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ([['profesores', 'Profesores'], ['materias', 'Materias'], ['resenas', 'Reseñas'], ['recursos', 'Recursos']] as [$clave, $etiqueta])
                    <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-3 backdrop-blur">
                        <dt class="text-xs text-marca-200">{{ $etiqueta }}</dt>
                        <dd class="text-2xl font-bold tabular-nums">{{ number_format($totales[$clave]) }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    <div class="mx-auto max-w-6xl space-y-14 px-4 py-12 sm:px-6">
        {{-- Mejor valorados --}}
        <section>
            <div class="mb-5 flex items-end justify-between gap-4">
                <div>
                    <h2 class="titulo-seccion">Profesores mejor valorados</h2>
                    <p class="text-sm text-stone-500">Según el promedio de las reseñas publicadas.</p>
                </div>
                <a href="{{ route('profesores.index') }}" class="enlace shrink-0 text-sm">Ver todos</a>
            </div>
            @if ($mejoresProfesores->isEmpty())
                <x-vacio icono="usuarios" titulo="Todavía no hay profesores calificados" />
            @else
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($mejoresProfesores as $profesor)
                        <x-tarjeta-elemento :elemento="$profesor" />
                    @endforeach
                </div>
            @endif
        </section>

        <section>
            <div class="mb-5 flex items-end justify-between gap-4">
                <div>
                    <h2 class="titulo-seccion">Materias mejor valoradas</h2>
                    <p class="text-sm text-stone-500">Revisa también sus recursos de estudio.</p>
                </div>
                <a href="{{ route('materias.index') }}" class="enlace shrink-0 text-sm">Ver todas</a>
            </div>
            @if ($mejoresMaterias->isEmpty())
                <x-vacio icono="libro" titulo="Todavía no hay materias calificadas" />
            @else
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($mejoresMaterias as $materia)
                        <x-tarjeta-elemento :elemento="$materia" />
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Recientes --}}
        <section>
            <div class="mb-5">
                <h2 class="titulo-seccion">Reseñas recientes</h2>
                <p class="text-sm text-stone-500">Lo último que compartieron los estudiantes.</p>
            </div>
            @if ($recientes->isEmpty())
                <x-vacio icono="comentario" titulo="Aún no hay reseñas">Sé la primera persona en compartir su experiencia.</x-vacio>
            @else
                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($recientes as $resena)
                        @php $objetivo = $resena->objetivo(); @endphp
                        <a href="{{ $objetivo?->urlFicha() }}#resena-{{ $resena->id }}" class="tarjeta group flex flex-col p-5 transition hover:-translate-y-0.5 hover:shadow-elevada">
                            <div class="flex items-center gap-2.5">
                                <x-avatar :nombre="$resena->nombreAutorPublico()" :anonimo="$resena->anonima" tamano="sm" />
                                <span class="truncate text-sm font-semibold text-stone-800">{{ $resena->nombreAutorPublico() }}</span>
                                <x-estrellas :valor="$resena->calificacion" tamano="sm" class="ml-auto" />
                            </div>
                            <p class="mt-3 line-clamp-3 flex-1 text-sm leading-relaxed text-stone-600">{{ $resena->texto }}</p>
                            <p class="mt-4 flex items-center gap-1.5 border-t border-stone-100 pt-3 text-xs text-stone-500">
                                <x-icono :nombre="$resena->profesor_id ? 'usuario' : 'libro'" class="size-3.5" />
                                <span class="truncate font-medium text-stone-700 group-hover:text-marca-800">{{ $objetivo?->nombre }}</span>
                                <span class="ml-auto shrink-0"><x-fecha :valor="$resena->created_at" /></span>
                            </p>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        @guest
            <section class="tarjeta flex flex-col items-start gap-5 bg-gradient-to-br from-white to-marca-50 p-8 sm:flex-row sm:items-center">
                <span class="inline-flex size-14 shrink-0 items-center justify-center rounded-2xl bg-marca-700 text-white">
                    <x-icono nombre="comentario" class="size-7" />
                </span>
                <div class="flex-1">
                    <h2 class="text-xl font-semibold tracking-tight text-stone-900">¿Ya cursaste alguna materia?</h2>
                    <p class="mt-1 text-sm text-stone-600">Crea tu cuenta para publicar reseñas (incluso de forma anónima), comentar, reaccionar y compartir material.</p>
                </div>
                <a href="{{ route('registro') }}" class="btn-primario">Crear cuenta gratis</a>
            </section>
        @endguest
    </div>
@endsection
