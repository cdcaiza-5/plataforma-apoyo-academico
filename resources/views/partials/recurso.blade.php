{{-- Tarjeta de recurso académico. Requiere: $recurso; opcional: $favoritos (ids), $mostrarMateria --}}
@php
    $usuario = auth()->user();
    $esFavorito = in_array($recurso->id, $favoritos ?? [], true);
@endphp

<article id="recurso-{{ $recurso->id }}" class="tarjeta p-5 sm:p-6">
    <div class="flex items-start gap-3.5">
        <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-md border border-stone-200 bg-stone-50 text-stone-500">
            <x-icono nombre="carpeta" class="size-5" />
        </span>
        <div class="min-w-0 flex-1">
            <a href="{{ route('recursos.show', $recurso) }}" class="font-semibold text-stone-900 hover:text-marca-800">{{ $recurso->titulo }}</a>
            <p class="mt-0.5 text-xs text-stone-500">
                Compartido por <span class="font-medium text-stone-700">{{ $recurso->autor?->name }}</span>
                · <x-fecha :valor="$recurso->created_at" />
                @if ($mostrarMateria ?? false)
                    · <a href="{{ route('materias.show', [$recurso->materia, 'pestana' => 'recursos']) }}" class="enlace">{{ $recurso->materia->nombre }}</a>
                @endif
            </p>
        </div>
        @activo
            <form method="POST" action="{{ route('favoritos.alternar') }}" data-favorito>
                @csrf
                <input type="hidden" name="tipo" value="recurso">
                <input type="hidden" name="id" value="{{ $recurso->id }}">
                <button type="submit" class="group/fav btn-fantasma btn-chico data-[guardado=true]:text-marca-700"
                    data-guardado="{{ $esFavorito ? 'true' : 'false' }}" aria-pressed="{{ $esFavorito ? 'true' : 'false' }}" title="Guardar en favoritos">
                    <x-icono nombre="marcador" class="size-4 group-data-[guardado=true]/fav:fill-current" />
                    <span data-texto class="hidden sm:inline">{{ $esFavorito ? 'Guardado' : 'Guardar' }}</span>
                </button>
            </form>
        @endactivo
    </div>

    @if ($recurso->descripcion)
        <p class="mt-3 text-sm leading-relaxed whitespace-pre-line text-stone-600">{{ $recurso->descripcion }}</p>
    @endif

    @include('partials.archivos-adjuntos', ['archivos' => $recurso->archivos])

    @if ($usuario && ! $usuario->estaBloqueado() && ! $recurso->esDe($usuario))
        <div class="mt-3">
            @include('partials.iniciar-chat', ['tipo' => 'recurso', 'id' => $recurso->id])
        </div>
    @endif
</article>
