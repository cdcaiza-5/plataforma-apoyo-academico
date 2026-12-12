@php
    $usuario = auth()->user();
    // Una cuenta bloqueada conserva Mi cuenta y Cerrar sesión; el resto lo rechazaría CuentaActiva.
    $activo = $usuario && ! $usuario->estaBloqueado();
@endphp

<header class="sticky top-0 z-30 border-b border-stone-200 bg-white">
    <div class="mx-auto flex h-15 max-w-6xl items-center gap-2 px-4 sm:gap-4 sm:px-6">
        <a href="{{ route('inicio') }}" class="flex min-w-0 items-center gap-2" aria-label="Apoyo Académico, inicio">
            <span class="inline-flex size-7.5 items-center justify-center rounded bg-marca-700 text-white">
                <x-icono nombre="birrete" class="size-4.5" />
            </span>
            <span class="font-serif text-base leading-tight font-semibold tracking-tight text-stone-900 sm:text-lg">Apoyo Académico</span>
        </a>

        <nav class="hidden items-center gap-5 md:flex" aria-label="Principal">
            <a href="{{ route('profesores.index') }}"
                @class(['border-b-2 py-2 text-sm font-medium transition', 'border-marca-600 text-stone-900' => request()->routeIs('profesores.*'), 'border-transparent text-stone-500 hover:text-stone-800' => ! request()->routeIs('profesores.*')])>Profesores</a>
            <a href="{{ route('materias.index') }}"
                @class(['border-b-2 py-2 text-sm font-medium transition', 'border-marca-600 text-stone-900' => request()->routeIs('materias.*'), 'border-transparent text-stone-500 hover:text-stone-800' => ! request()->routeIs('materias.*')])>Materias</a>
            <a href="{{ route('materias.malla') }}"
                @class(['border-b-2 py-2 text-sm font-medium transition', 'border-marca-600 text-stone-900' => request()->routeIs('materias.malla'), 'border-transparent text-stone-500 hover:text-stone-800' => ! request()->routeIs('materias.malla')])>Malla</a>
        </nav>

        <form action="{{ route('buscar') }}" method="GET" class="ml-auto hidden w-full max-w-70 lg:block" role="search">
            <label class="relative block">
                <span class="sr-only">Buscar profesores o materias</span>
                <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-stone-500" />
                <input type="search" name="q" value="{{ request()->routeIs('buscar') ? request('q') : '' }}" placeholder="Buscar profesor o materia…"
                    class="campo py-2 pr-3 pl-9">
            </label>
        </form>

        <div class="ml-auto flex shrink-0 items-center gap-2 lg:ml-0">
            @auth
                @if ($activo)
                <a href="{{ route('chat.index') }}" class="btn-secundario px-2.5" aria-label="Mensajes" @if (request()->routeIs('chat.*')) aria-current="true" @endif>
                    <x-icono nombre="comentario" class="size-4" />
                    <span class="hidden xl:inline">Mensajes</span>
                </a>
                <a href="{{ route('resenas.create') }}" class="btn-primario hidden sm:inline-flex">
                    <x-icono nombre="estrella" class="size-4" /> Escribir reseña
                </a>
                @endif

                <details class="relative" data-desplegable>
                    <summary class="flex items-center gap-2 rounded py-0.5 pr-2 pl-0.5 transition hover:bg-stone-100" aria-label="Menú de cuenta">
                        <x-avatar :nombre="$usuario->name" :foto="$usuario->foto_perfil ? route('perfil.foto', $usuario) : null" tamano="sm" />
                        <span class="hidden max-w-32 truncate text-sm font-medium text-stone-800 sm:inline">{{ $usuario->name }}</span>
                        <x-icono nombre="abajo" class="hidden size-4 text-stone-500 sm:block" />
                    </summary>
                    <div class="absolute right-0 mt-1 w-60 animate-aparecer rounded-md border border-stone-200 bg-white p-1.5 shadow-menu">
                        <p class="px-3 py-2">
                            <span class="block truncate text-sm font-semibold text-stone-900">{{ $usuario->name }}</span>
                            <span class="block text-xs text-stone-500">{{ $usuario->rol->etiqueta() }}</span>
                        </p>
                        <hr class="my-1 border-stone-200">
                        @if ($activo)
                        <a href="{{ route('presencia.index') }}" class="flex items-center gap-2.5 rounded px-3 py-2 text-sm text-stone-700 hover:bg-stone-100 hover:no-underline">
                            <x-icono nombre="usuarios" class="size-4" /> Usuarios en línea
                        </a>
                        @endif
                        <a href="{{ route('perfil') }}" class="flex items-center gap-2.5 rounded px-3 py-2 text-sm text-stone-700 hover:bg-stone-100 hover:no-underline">
                            <x-icono nombre="usuario" class="size-4" /> Mi cuenta
                        </a>
                        @if ($activo)
                        <a href="{{ route('perfil.historial') }}" class="flex items-center gap-2.5 rounded px-3 py-2 text-sm text-stone-700 hover:bg-stone-100 hover:no-underline">
                            <x-icono nombre="reloj" class="size-4" /> Mi historial
                        </a>
                        <a href="{{ route('perfil.favoritos') }}" class="flex items-center gap-2.5 rounded px-3 py-2 text-sm text-stone-700 hover:bg-stone-100 hover:no-underline">
                            <x-icono nombre="marcador" class="size-4" /> Favoritos
                        </a>
                        @endif
                        @if ($usuario->esAdministrador())
                            <a href="{{ route('admin.panel') }}" class="flex items-center gap-2.5 rounded px-3 py-2 text-sm font-medium text-marca-800 hover:bg-marca-50 hover:no-underline">
                                <x-icono nombre="escudo" class="size-4" /> Administración
                            </a>
                        @endif
                        <hr class="my-1 border-stone-200">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="flex w-full items-center gap-2.5 rounded px-3 py-2 text-sm text-stone-700 hover:bg-stone-100">
                                <x-icono nombre="salir" class="size-4" /> Cerrar sesión
                            </button>
                        </form>
                    </div>
                </details>
            @else
                <a href="{{ route('login') }}" class="text-sm font-medium text-stone-500 hover:text-stone-800">Iniciar sesión</a>
                <a href="{{ route('registro') }}" class="btn-primario hidden sm:inline-flex">Crear cuenta</a>
            @endauth

            <button type="button" class="btn-secundario px-2.5 md:hidden" data-menu-boton aria-label="Abrir menú">
                <x-icono nombre="menu" /><span class="sr-only sm:not-sr-only">Menú</span>
            </button>
        </div>
    </div>

    {{-- Menú móvil --}}
    <div class="hidden border-t border-stone-200 px-4 py-4 md:hidden" data-menu>
        <form action="{{ route('buscar') }}" method="GET" class="mb-3" role="search">
            <label class="relative block">
                <span class="sr-only">Buscar</span>
                <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-stone-500" />
                <input type="search" name="q" placeholder="Buscar profesor o materia…" class="campo py-2 pr-3 pl-9">
            </label>
        </form>
        <nav class="mb-3 grid" aria-label="Móvil">
            <a href="{{ route('profesores.index') }}" class="border-b border-stone-200 py-2 text-sm font-medium text-stone-800 hover:text-marca-700 hover:no-underline">Profesores</a>
            <a href="{{ route('materias.index') }}" class="border-b border-stone-200 py-2 text-sm font-medium text-stone-800 hover:text-marca-700 hover:no-underline">Materias</a>
            <a href="{{ route('materias.malla') }}" class="border-b border-stone-200 py-2 text-sm font-medium text-stone-800 hover:text-marca-700 hover:no-underline">Malla de Software</a>
        </nav>
        <div class="flex flex-wrap items-center gap-2">
            @auth
                @if ($activo)
                <a href="{{ route('resenas.create') }}" class="btn-primario">
                    <x-icono nombre="estrella" class="size-4" /> Escribir reseña
                </a>
                @endif
                <a href="{{ route('perfil') }}" class="btn-secundario">Mi cuenta</a>
            @else
                <a href="{{ route('registro') }}" class="btn-primario">Crear cuenta</a>
                <a href="{{ route('login') }}" class="btn-secundario">Iniciar sesión</a>
            @endauth
        </div>
    </div>
</header>
