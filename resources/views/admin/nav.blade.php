{{-- Encabezado común del área de administración. --}}
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <p class="flex items-center gap-1.5 text-xs font-semibold tracking-wide text-amber-700 uppercase">
            <x-icono nombre="escudo" class="size-3.5" /> Administración
        </p>
        <h1 class="mt-1 titulo-pagina">{{ $titulo }}</h1>
        @isset($subtitulo)<p class="mt-1 text-stone-500">{{ $subtitulo }}</p>@endisset
    </div>
    @isset($accionUrl)
        <a href="{{ $accionUrl }}" class="btn-primario shrink-0"><x-icono nombre="mas" class="size-4" /> {{ $accionTexto }}</a>
    @endisset
</div>
<nav class="mt-6 flex gap-1 overflow-x-auto border-b border-stone-200" aria-label="Secciones de administración">
    @foreach ([['admin.panel', 'admin.panel', 'Panel', 'panel'], ['admin.reportes.index', 'admin.reportes.*', 'Reportes', 'bandera'], ['admin.usuarios.index', 'admin.usuarios.*', 'Usuarios', 'usuario'], ['admin.profesores.index', 'admin.profesores.*', 'Profesores', 'usuarios'], ['admin.materias.index', 'admin.materias.*', 'Materias', 'libro']] as [$ruta, $patron, $etiqueta, $icono])
        <a href="{{ route($ruta) }}" @class([
            '-mb-px inline-flex shrink-0 items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition',
            'border-marca-600 text-marca-800' => request()->routeIs($patron),
            'border-transparent text-stone-500 hover:text-stone-800' => ! request()->routeIs($patron),
        ])>
            <x-icono :nombre="$icono" class="size-4" /> {{ $etiqueta }}
        </a>
    @endforeach
</nav>
