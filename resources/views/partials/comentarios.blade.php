{{-- Comentarios de una reseña (RF-08), en orden cronológico y sin anidar. --}}
@php
    $usuario = auth()->user();
    $total = $resena->comentarios->count();
@endphp

<details class="group/com mt-2">
    <summary class="-ml-2 inline-flex items-center gap-1.5 rounded px-2 py-1 text-sm font-medium text-stone-600 hover:bg-stone-100 hover:text-stone-900">
        <x-icono nombre="comentario" class="size-4" />
        {{-- «Comentar» sin comentarios; «1 comentario», «2 comentarios»… después (app.js mantiene el texto al vuelo). --}}
        <span data-total-comentarios="{{ $resena->id }}" data-total="{{ $total }}">{{ $total === 0 ? 'Comentar' : trans_choice('{1} :n comentario|[2,*] :n comentarios', $total, ['n' => $total]) }}</span>
        <x-icono nombre="abajo" class="size-3.5 transition group-open/com:rotate-180" />
    </summary>

    {{-- Hilo con línea vertical a la izquierda --}}
    <div class="mt-3 ml-2 border-l-2 border-stone-200 pt-1 pl-4 sm:ml-6">
        <ol class="space-y-4" data-comentarios="{{ $resena->id }}">
            @forelse ($resena->comentarios as $comentario)
                <li id="comentario-{{ $comentario->id }}" data-comentario="{{ $comentario->id }}" class="scroll-mt-24 flex gap-3 transition">
                    <x-avatar :nombre="$comentario->nombreAutorPublico()" :anonimo="$comentario->anonimo || ! $comentario->autor" tamano="sm" class="mt-0.5" />
                    <div class="min-w-0 flex-1">
                        <p class="flex flex-wrap items-baseline gap-x-2 text-xs text-stone-500">
                            <span class="text-sm font-semibold text-stone-800">{{ $comentario->nombreAutorPublico() }}</span>
                            @if ($usuario && ! $comentario->anonimo)
                                <span data-presencia-comentario="{{ $comentario->id }}" class="font-medium text-marca-700" @unless ($comentario->autor_en_linea) hidden @endunless>● En línea</span>
                            @endif
                            · <x-fecha :valor="$comentario->created_at" />
                        </p>
                        <p class="mt-1 text-sm whitespace-pre-line text-stone-700">{{ $comentario->texto }}</p>
                    </div>
                    @activo
                        <div class="-my-1 flex shrink-0 items-center">
                            @if ($comentario->esDe($usuario))
                                <form method="POST" action="{{ route('comentarios.destroy', $comentario) }}" data-confirmar="¿Eliminar tu comentario?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn-fantasma btn-chico px-1.5 hover:text-rose-700" title="Eliminar comentario">
                                        <x-icono nombre="papelera" class="size-3.5" /><span class="sr-only">Eliminar</span>
                                    </button>
                                </form>
                            @else
                                @include('partials.reportar', ['tipo' => 'comentario', 'id' => $comentario->id])
                                @if ($usuario->esAdministrador())
                                    <form method="POST" action="{{ route('admin.comentarios.retirar', $comentario) }}" data-confirmar="¿Retirar este comentario por moderación?">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn-fantasma btn-chico px-1.5 text-rose-700" title="Retirar (moderación)">
                                            <x-icono nombre="escudo" class="size-3.5" /><span class="sr-only">Retirar</span>
                                        </button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    @endactivo
                </li>
            @empty
                <li data-sin-comentarios class="text-sm text-stone-500">Aún no hay comentarios.</li>
            @endforelse
        </ol>

        @activo
            <form method="POST" action="{{ route('comentarios.store', $resena) }}" class="mt-4 grid grid-cols-[minmax(0,1fr)_auto] items-start gap-2">
                @csrf
                <label class="flex-1">
                    <span class="sr-only">Escribe un comentario</span>
                    <textarea name="texto" rows="1" maxlength="1000" required class="campo min-h-10 resize-y py-2" placeholder="Escribe un comentario…"></textarea>
                </label>
                <button class="btn-secundario">Comentar</button>
                <label class="col-span-2 flex items-center gap-2 text-sm text-stone-600">
                    <input type="checkbox" name="anonimo" value="1" @checked(old('anonimo'))>
                    Publicar como anónimo
                </label>
            </form>
        @elseif (! $usuario)
            <p class="mt-4 text-sm text-stone-500"><a href="{{ route('login') }}" class="enlace">Inicia sesión</a> para comentar.</p>
        @endif
    </div>
</details>
