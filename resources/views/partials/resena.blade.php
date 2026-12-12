{{-- Reseña. Requiere: $resena; opcional: $favoritas (ids), $ficha ('profesor'|'materia': la ficha donde se muestra). --}}
@php
    $usuario = auth()->user();
    $esAutor = $resena->esDe($usuario);
    $esFavorita = in_array($resena->id, $favoritas ?? [], true);
    $ficha ??= null;
@endphp

<article id="resena-{{ $resena->id }}" class="scroll-mt-24 border-b border-stone-200 py-5 transition">
    <header class="flex items-start gap-3">
        <x-avatar :nombre="$resena->nombreAutorPublico()" :anonimo="$resena->anonima" tamano="sm" />
        <div class="min-w-0 flex-1">
            <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
                <span class="font-semibold text-stone-900">{{ $resena->nombreAutorPublico() }}</span>
                @if ($esAutor)
                    <span class="insignia border-marca-200 bg-marca-50 text-marca-800">Tú{{ $resena->anonima ? ' · visible como anónima' : '' }}</span>
                @endif
            </p>
            <p class="mt-0.5 text-xs text-stone-500">
                <x-fecha :valor="$resena->created_at" />
                @if ($resena->fueEditada())
                    · <span title="Editada {{ $resena->updated_at->diffForHumans() }}">editada</span>
                @endif
            </p>
        </div>
        <x-estrellas :valor="$resena->calificacion" tamano="sm" />
    </header>

    @if ($resena->texto !== null)
        <p class="mt-3 max-w-prose text-[15px] leading-relaxed whitespace-pre-line text-stone-700 sm:ml-10">{{ $resena->texto }}</p>
    @endif

    {{-- En una ficha solo se nombra lo que la ficha no dice: la materia en la de un profesor y el docente en la de una materia. --}}
    @if ($ficha === 'profesor')
        @if ($resena->materia_id)
            <p class="mt-2 text-sm text-stone-600 sm:ml-10">en <a class="enlace" href="{{ $resena->materia->urlFicha() }}">{{ $resena->materia->nombre }}</a></p>
        @endif
    @elseif ($ficha === 'materia')
        @if ($resena->profesor_id)
            <p class="mt-2 text-sm text-stone-600 sm:ml-10">con <a class="enlace" href="{{ $resena->profesor->urlFicha() }}">{{ $resena->profesor->nombre }}</a></p>
        @endif
    @else
        <p class="mt-2 text-sm text-stone-600 sm:ml-10">
            sobre
            @if ($resena->profesor_id)
                <a class="enlace" href="{{ $resena->profesor->urlFicha() }}">{{ $resena->profesor->nombre }}</a>
            @endif
            @if ($resena->profesor_id && $resena->materia_id) en @endif
            @if ($resena->materia_id)
                <a class="enlace" href="{{ $resena->materia->urlFicha() }}">{{ $resena->materia->nombre }}</a>
            @endif
        </p>
    @endif

    @if ($resena->relationLoaded('archivos') && $resena->archivos->isNotEmpty())
        <div class="sm:ml-10">
            @include('partials.archivos-adjuntos', ['archivos' => $resena->archivos])
        </div>
    @endif

    <footer class="mt-4 flex flex-wrap items-center justify-between gap-2 sm:ml-10">
        @include('partials.reacciones', ['resena' => $resena])

        <div class="flex flex-wrap items-center gap-1">
            @activo
                @if (! $esAutor && ! $resena->anonima)
                    @include('partials.iniciar-chat', ['tipo' => 'resena', 'id' => $resena->id])
                @endif
                <form method="POST" action="{{ route('favoritos.alternar') }}" data-favorito>
                    @csrf
                    <input type="hidden" name="tipo" value="resena">
                    <input type="hidden" name="id" value="{{ $resena->id }}">
                    <button type="submit" class="group/fav btn-fantasma btn-chico data-[guardado=true]:text-marca-700"
                        data-guardado="{{ $esFavorita ? 'true' : 'false' }}" aria-pressed="{{ $esFavorita ? 'true' : 'false' }}" title="Guardar en favoritos">
                        <x-icono nombre="marcador" class="size-4 group-data-[guardado=true]/fav:fill-current" />
                        <span data-texto>{{ $esFavorita ? 'Guardado' : 'Guardar' }}</span>
                    </button>
                </form>

                @if ($esAutor)
                    <a href="{{ route('resenas.edit', $resena) }}" class="btn-fantasma btn-chico" title="Editar">
                        <x-icono nombre="lapiz" class="size-4" /><span class="sr-only">Editar</span>
                    </a>
                    <form method="POST" action="{{ route('resenas.destroy', $resena) }}" data-confirmar="¿Eliminar tu reseña? Dejará de mostrarse y saldrá del promedio.">
                        @csrf
                        @method('DELETE')
                        <button class="btn-fantasma btn-chico text-rose-700 hover:bg-rose-50 hover:text-rose-800" title="Eliminar">
                            <x-icono nombre="papelera" class="size-4" /><span class="sr-only">Eliminar</span>
                        </button>
                    </form>
                @else
                    @include('partials.reportar', ['tipo' => 'resena', 'id' => $resena->id])
                    @if ($usuario->esAdministrador())
                        <form method="POST" action="{{ route('admin.resenas.retirar', $resena) }}" data-confirmar="¿Retirar esta reseña por moderación?">
                            @csrf
                            @method('DELETE')
                            <button class="btn-fantasma btn-chico text-rose-700 hover:bg-rose-50 hover:text-rose-800" title="Retirar (moderación)">
                                <x-icono nombre="escudo" class="size-4" /><span class="hidden sm:inline">Retirar</span>
                            </button>
                        </form>
                    @endif
                @endif
            @endactivo
        </div>
    </footer>

    @if ($resena->relationLoaded('comentarios'))
        <div class="sm:ml-10">
            @include('partials.comentarios', ['resena' => $resena])
        </div>
    @endif
</article>
