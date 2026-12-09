@php $usuario = auth()->user(); @endphp

<header class="sticky top-0 z-30 border-b border-stone-200/80 bg-white/85 backdrop-blur-md">
    <div class="mx-auto flex h-16 max-w-6xl items-center gap-3 px-4 sm:px-6">
        <a href="{{ route('inicio') }}" class="flex shrink-0 items-center gap-2.5" aria-label="Inicio">
            <span class="inline-flex size-9 items-center justify-center rounded-xl bg-marca-700 text-white shadow-suave">
                <x-icono nombre="birrete" class="size-5" />
            </span>
            <span class="hidden leading-tight sm:block">
                <span class="block text-[15px] font-bold tracking-tight text-stone-900">Apoyo Académico</span>
                <span class="block text-[11px] font-medium text-stone-500">Reseñas y recursos estudiantiles</span>
            </span>
        </a>

        <nav class="ml-2 hidden items-center gap-1 md:flex" aria-label="Principal">
            <a href="{{ route('profesores.index') }}" @class(['btn-fantasma', 'bg-stone-100 text-stone-900' => request()->routeIs('profesores.*')])>Profesores</a>
            <a href="{{ route('materias.index') }}" @class(['btn-fantasma', 'bg-stone-100 text-stone-900' => request()->routeIs('materias.*')])>Materias</a>
        </nav>

        <form action="{{ route('buscar') }}" method="GET" class="ml-auto hidden w-full max-w-xs lg:block" role="search">
            <label class="relative block">
                <span class="sr-only">Buscar profesores o materias</span>
                <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-stone-400" />
                <input type="search" name="q" value="{{ request()->routeIs('buscar') ? request('q') : '' }}" placeholder="Buscar profesor o materia…"
                    class="campo rounded-full py-2 pl-9 shadow-none">
            </label>
        </form>

        <div class="ml-auto flex items-center gap-2 lg:ml-2">
            @auth
                <a href="{{ route('resenas.create') }}" class="btn-primario hidden sm:inline-flex">
                    <x-icono nombre="mas" class="size-4" /> Escribir reseña
                </a>

                <details class="relative" data-desplegable>
                    <summary class="flex items-center gap-1.5 rounded-full p-0.5 pr-2 transition hover:bg-stone-100" aria-label="Menú de cuenta">
                        <x-avatar :nombre="$usuario->name" tamano="md" />
                        <x-icono nombre="abajo" class="size-4 text-stone-500" />
                    </summary>
                    <div class="absolute right-0 mt-2 w-64 animate-aparecer overflow-hidden rounded-2xl border border-stone-200 bg-white p-1.5 shadow-elevada">
                        <div class="px-3 py-2.5">
                            <p class="truncate text-sm font-semibold text-stone-900">{{ $usuario->name }}</p>
                            <p class="text-xs text-stone-500">{{ $usuario->rol->etiqueta() }}</p>
                        </div>
                        <div class="my-1 h-px bg-stone-100"></div>
                        <a href="{{ route('perfil') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-stone-700 hover:bg-stone-100">
                            <x-icono nombre="usuario" class="size-4" /> Mi cuenta
                        </a>
                        <a href="{{ route('perfil.historial') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-stone-700 hover:bg-stone-100">
                            <x-icono nombre="reloj" class="size-4" /> Mi historial
                        </a>
                        <a href="{{ route('perfil.favoritos') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-stone-700 hover:bg-stone-100">
                            <x-icono nombre="marcador" class="size-4" /> Favoritos
                        </a>
                        @if ($usuario->esAdministrador())
                            <a href="{{ route('admin.panel') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-marca-800 hover:bg-marca-50">
                                <x-icono nombre="escudo" class="size-4" /> Administración
                            </a>
                        @endif
                        <div class="my-1 h-px bg-stone-100"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-stone-700 hover:bg-stone-100">
                                <x-icono nombre="salir" class="size-4" /> Cerrar sesión
                            </button>
                        </form>
                    </div>
                </details>
            @else
                <a href="{{ route('login') }}" class="btn-fantasma">Iniciar sesión</a>
                <a href="{{ route('registro') }}" class="btn-primario hidden sm:inline-flex">Crear cuenta</a>
            @endauth

            <button type="button" class="btn-fantasma px-2.5 md:hidden" data-menu-boton aria-label="Abrir menú">
                <x-icono nombre="menu" />
            </button>
        </div>
    </div>

    {{-- Menú móvil --}}
    <div class="hidden border-t border-stone-200 bg-white px-4 py-3 md:hidden" data-menu>
        <form action="{{ route('buscar') }}" method="GET" class="mb-3" role="search">
            <label class="relative block">
                <span class="sr-only">Buscar</span>
                <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-stone-400" />
                <input type="search" name="q" placeholder="Buscar profesor o materia…" class="campo rounded-full pl-9">
            </label>
        </form>
        <nav class="grid gap-1" aria-label="Móvil">
            <a href="{{ route('profesores.index') }}" class="rounded-xl px-3 py-2 text-sm font-medium hover:bg-stone-100">Profesores</a>
            <a href="{{ route('materias.index') }}" class="rounded-xl px-3 py-2 text-sm font-medium hover:bg-stone-100">Materias</a>
            @auth
                <a href="{{ route('resenas.create') }}" class="rounded-xl px-3 py-2 text-sm font-medium text-marca-800 hover:bg-marca-50">Escribir reseña</a>
            @else
                <a href="{{ route('registro') }}" class="rounded-xl px-3 py-2 text-sm font-medium text-marca-800 hover:bg-marca-50">Crear cuenta</a>
            @endauth
        </nav>
    </div>
</header>
