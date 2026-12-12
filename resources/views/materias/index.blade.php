@extends('layouts.app')

@section('titulo', 'Materias')

@section('contenido')
    <div class="mx-auto max-w-6xl px-4 pt-8 sm:px-6">
        <header class="border-b border-stone-200 pb-5">
                <h1 class="titulo-pagina">{{ $porSemestre ? 'Materias por semestre' : 'Todas las materias' }}</h1>
        </header>
        @php
            $rutaCatalogo = $porSemestre ? 'materias.semestres' : 'materias.index';
            $filtros = ['q' => $q, 'semestre' => $semestreSeleccionado];
        @endphp
        <nav class="mt-5 flex flex-wrap gap-2" aria-label="Vistas del catálogo">
            <a href="{{ route('materias.index', $filtros) }}" class="{{ $porSemestre ? 'btn-secundario' : 'btn-primario' }}" @if (! $porSemestre) aria-current="page" @endif>Todas las materias</a>
            <a href="{{ route('materias.semestres', $filtros) }}" class="{{ $porSemestre ? 'btn-primario' : 'btn-secundario' }}" @if ($porSemestre) aria-current="page" @endif>Por semestre</a>
            <a href="{{ route('materias.malla') }}" class="btn-secundario">Malla de Software</a>
        </nav>

        <div class="mt-6 grid items-start gap-6 pb-10 md:grid-cols-[14rem_minmax(0,1fr)]">
            <aside class="tarjeta p-4" aria-labelledby="filtros-materias">
                <h2 id="filtros-materias" class="font-serif text-lg font-semibold">Filtrar materias</h2>
                <form method="GET" action="{{ route($rutaCatalogo) }}" class="mt-4 grid gap-4" role="search">
                    {{-- Se aplica con Enter o al elegir un semestre; sin JavaScript queda el botón. --}}
                    <label class="relative block">
                        <span class="etiqueta">Nombre o código</span>
                        <x-icono nombre="buscar" class="pointer-events-none absolute bottom-3 left-3 size-4 text-stone-500" />
                        <input type="search" name="q" value="{{ $q }}" placeholder="Ej. Redes" class="campo pl-9">
                    </label>
                    @if ($porSemestre)
                        {{-- La vista ya agrupa por semestre: solo se filtra por nombre. --}}
                        @if ($semestreSeleccionado !== null)
                            <input type="hidden" name="semestre" value="{{ $semestreSeleccionado }}">
                        @endif
                    @else
                        <label>
                            <span class="etiqueta">Semestre</span>
                            <select name="semestre" class="campo" onchange="this.form.submit()">
                                <option value="">Todos los semestres</option>
                                @foreach (range(1, 8) as $periodo)
                                    <option value="{{ $periodo }}" @selected($semestreSeleccionado === $periodo)>Semestre {{ $periodo }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                    <noscript><button class="btn-primario w-full">Aplicar filtros</button></noscript>
                    @if ($q !== '' || $semestreSeleccionado !== null)
                        <a href="{{ route($rutaCatalogo) }}" class="enlace text-sm">Limpiar filtros</a>
                    @endif
                </form>
            </aside>
            <div>
                @if ($materias->isEmpty())
                    <x-vacio icono="buscar" titulo="No hay materias para estos filtros">
                        <a href="{{ route($rutaCatalogo) }}" class="enlace">Ver el catálogo completo</a>
                    </x-vacio>
                @elseif ($porSemestre)
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($materias->groupBy(fn ($materia) => $materia->semestre ?? 9)->sortKeys() as $semestre => $grupo)
                            <section class="tarjeta p-5">
                                <h2 class="font-serif text-xl font-semibold">{{ $semestre === 9 ? 'Sin semestre asignado' : 'Semestre '.$semestre }}</h2>
                                <ul class="mt-3 divide-y divide-stone-200">
                                    @foreach ($grupo as $materia)
                                        <li class="py-2">
                                            <a href="{{ $materia->urlFicha() }}" class="enlace">{{ $materia->nombre }}</a>
                                            <span class="block font-mono text-xs text-stone-500">{{ $materia->codigo }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </section>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-stone-500">{{ $materias->total() }} {{ $materias->total() === 1 ? 'materia' : 'materias' }}</p>

                    <div class="mt-2 border-t border-stone-200">
                        @foreach ($materias as $materia)
                            <x-tarjeta-elemento :elemento="$materia">
                                @if ($materia->semestre || $materia->recursos_count)
                                    <p class="mt-1 text-sm text-stone-500">
                                        {{ collect([
                                            $materia->semestre ? 'Semestre '.$materia->semestre : null,
                                            $materia->recursos_count ? $materia->recursos_count.' '.($materia->recursos_count === 1 ? 'recurso' : 'recursos') : null,
                                        ])->filter()->join(' · ') }}
                                    </p>
                                @endif
                            </x-tarjeta-elemento>
                        @endforeach
                    </div>

                    {{ $materias->links('partials.paginacion') }}
                @endif
            </div>
        </div>
    </div>
@endsection
