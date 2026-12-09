{{-- Comentarios de una reseña (RF-08), en orden cronológico y sin anidar. --}}
@php
    $usuario = auth()->user();
    $total = $resena->comentarios->count();
@endphp

<details class="group/com mt-3">
    <summary class="inline-flex items-center gap-1.5 rounded-lg px-1 py-0.5 text-sm font-medium text-stone-600 hover:text-stone-900">
        <x-icono nombre="comentario" class="size-4" />
        Comentarios · <span data-total-comentarios="{{ $resena->id }}">{{ $total }}</span>
        <x-icono nombre="abajo" class="size-4 transition group-open/com:rotate-180" />
    </summary>

    <div class="mt-3 space-y-3">
        <ol class="space-y-2" data-comentarios="{{ $resena->id }}">
            @forelse ($resena->comentarios as $comentario)
                <li id="comentario-{{ $comentario->id }}" data-comentario="{{ $comentario->id }}" class="scroll-mt-24 rounded-xl bg-stone-50 px-3.5 py-2.5 transition">
                    <div class="flex items-start gap-2">
                        <p class="flex-1 text-xs text-stone-500">
                            <span class="font-semibold text-stone-800">{{ $comentario->autor?->name }}</span>
                            · <x-fecha :valor="$comentario->created_at" />
                        </p>
                        @auth
                            <div class="-my-1 flex items-center">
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
                        @endauth
                    </div>
                    <p class="mt-1 text-sm whitespace-pre-line text-stone-700">{{ $comentario->texto }}</p>
                </li>
            @empty
                <li data-sin-comentarios class="px-1 text-sm text-stone-500">Aún no hay comentarios.</li>
            @endforelse
        </ol>

        @auth
            <form method="POST" action="{{ route('comentarios.store', $resena) }}" class="flex items-start gap-2">
                @csrf
                <x-avatar :nombre="$usuario->name" tamano="sm" class="mt-1.5 hidden sm:inline-flex" />
                <label class="flex-1">
                    <span class="sr-only">Escribe un comentario</span>
                    <textarea name="texto" rows="1" maxlength="1000" required class="campo min-h-10 resize-y py-2" placeholder="Escribe un comentario…"></textarea>
                </label>
                <button class="btn-secundario px-3.5">Comentar</button>
            </form>
        @else
            <p class="px-1 text-sm text-stone-500"><a href="{{ route('login') }}" class="enlace">Inicia sesión</a> para comentar.</p>
        @endauth
    </div>
</details>
