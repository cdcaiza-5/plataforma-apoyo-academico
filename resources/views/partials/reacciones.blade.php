{{-- Requiere: $resena (con reacciones cargadas) --}}
@php
    $conteos = $resena->conteoReacciones();
    $mia = $resena->reaccionDe(auth()->user());
    $claseBoton = 'inline-flex items-center gap-1.5 rounded-full border border-stone-200 bg-white px-2.5 py-1 text-sm transition hover:border-stone-300 hover:bg-stone-50 aria-pressed:border-marca-300 aria-pressed:bg-marca-50 aria-pressed:ring-1 aria-pressed:ring-marca-200';
@endphp

<div class="flex flex-wrap items-center gap-1.5" data-reacciones="{{ $resena->id }}">
    @foreach (\App\Enums\TipoReaccion::cases() as $tipo)
        @auth
            <form method="POST" action="{{ route('reacciones.store', $resena) }}" data-reaccion="{{ $resena->id }}">
                @csrf
                <input type="hidden" name="tipo" value="{{ $tipo->value }}">
                <button type="submit" class="{{ $claseBoton }}" data-tipo="{{ $tipo->value }}"
                    aria-pressed="{{ $mia === $tipo ? 'true' : 'false' }}" title="{{ $tipo->etiqueta() }}">
                    <span aria-hidden="true">{{ $tipo->emoji() }}</span>
                    <span data-conteo class="text-xs font-semibold text-stone-600 tabular-nums">{{ $conteos[$tipo->value] }}</span>
                    <span class="sr-only">{{ $tipo->etiqueta() }}</span>
                </button>
            </form>
        @else
            <a href="{{ route('login') }}" class="{{ $claseBoton }}" data-tipo="{{ $tipo->value }}" title="Inicia sesión para reaccionar">
                <span aria-hidden="true">{{ $tipo->emoji() }}</span>
                <span data-conteo class="text-xs font-semibold text-stone-600 tabular-nums">{{ $conteos[$tipo->value] }}</span>
                <span class="sr-only">{{ $tipo->etiqueta() }}</span>
            </a>
        @endauth
    @endforeach
</div>
