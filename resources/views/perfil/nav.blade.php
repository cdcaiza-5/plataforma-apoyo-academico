<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="titulo-pagina">{{ $titulo }}</h1>
        @isset($subtitulo)
            <p class="mt-1 text-stone-500">{{ $subtitulo }}</p>
        @endisset
    </div>
</div>
<nav class="mt-6 flex gap-1 overflow-x-auto border-b border-stone-200" aria-label="Secciones del perfil">
    @foreach ([['perfil', 'Mi cuenta', 'usuario'], ['perfil.historial', 'Historial', 'reloj'], ['perfil.favoritos', 'Favoritos', 'marcador']] as [$ruta, $etiqueta, $icono])
        <a href="{{ route($ruta) }}" @class([
            '-mb-px inline-flex shrink-0 items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition',
            'border-marca-600 text-marca-800' => request()->routeIs($ruta),
            'border-transparent text-stone-500 hover:text-stone-800' => ! request()->routeIs($ruta),
        ])>
            <x-icono :nombre="$icono" class="size-4" /> {{ $etiqueta }}
        </a>
    @endforeach
</nav>
