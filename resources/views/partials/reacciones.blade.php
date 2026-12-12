{{-- Requiere: $resena (con reacciones cargadas). Los conteos en cero no se muestran. --}}
@php
    $conteos = $resena->conteoReacciones();
    $usuario = auth()->user();
    $mia = $resena->reaccionDe($usuario);
    $claseBoton = 'inline-flex items-center gap-1.5 rounded border border-transparent px-2 py-1.5 text-sm text-stone-500 transition hover:bg-stone-100 hover:text-stone-800 aria-pressed:border-marca-200 aria-pressed:bg-marca-50 aria-pressed:text-marca-800';
@endphp

<div class="flex flex-wrap items-center gap-1.5" data-reacciones="{{ $resena->id }}">
    @foreach (\App\Enums\TipoReaccion::cases() as $tipo)
        @if ($usuario && ! $usuario->estaBloqueado())
            <form method="POST" action="{{ route('reacciones.store', $resena) }}" data-reaccion="{{ $resena->id }}">
                @csrf
                <input type="hidden" name="tipo" value="{{ $tipo->value }}">
                <button type="submit" class="{{ $claseBoton }}" data-tipo="{{ $tipo->value }}"
                    aria-pressed="{{ $mia === $tipo ? 'true' : 'false' }}" title="{{ $tipo->etiqueta() }}">
                    <span class="emoji-del-dispositivo" aria-hidden="true">{{ $tipo->emoji() }}</span>
                    <span data-conteo class="text-sm font-medium text-stone-600 tabular-nums" @if (! $conteos[$tipo->value]) hidden @endif>{{ $conteos[$tipo->value] }}</span>
                    <span class="sr-only">{{ $tipo->etiqueta() }}</span>
                </button>
            </form>
        @elseif ($usuario)
            <span class="{{ $claseBoton }} hover:bg-transparent hover:text-stone-500" data-tipo="{{ $tipo->value }}" title="{{ $tipo->etiqueta() }}">
                <span class="emoji-del-dispositivo" aria-hidden="true">{{ $tipo->emoji() }}</span>
                <span data-conteo class="text-sm font-medium text-stone-600 tabular-nums" @if (! $conteos[$tipo->value]) hidden @endif>{{ $conteos[$tipo->value] }}</span>
                <span class="sr-only">{{ $tipo->etiqueta() }}</span>
            </span>
        @else
            <a href="{{ route('login') }}" class="{{ $claseBoton }}" data-tipo="{{ $tipo->value }}" title="Inicia sesión para reaccionar">
                <span class="emoji-del-dispositivo" aria-hidden="true">{{ $tipo->emoji() }}</span>
                <span data-conteo class="text-sm font-medium text-stone-600 tabular-nums" @if (! $conteos[$tipo->value]) hidden @endif>{{ $conteos[$tipo->value] }}</span>
                <span class="sr-only">{{ $tipo->etiqueta() }}</span>
            </a>
        @endif
    @endforeach
</div>
