{{-- Calificación entera de 1 a 5 (RF-05). Opcional: $valor --}}
@php $valor = (int) old('calificacion', $valor ?? 0); @endphp

<fieldset>
    <legend class="etiqueta">Calificación</legend>
    <div class="flex flex-wrap items-center gap-3">
        <div class="selector-estrellas" data-selector-estrellas="texto-calificacion">
            @foreach ([5, 4, 3, 2, 1] as $n)
                <input type="radio" id="estrella-{{ $n }}" name="calificacion" value="{{ $n }}" @checked($valor === $n) required>
                <label for="estrella-{{ $n }}" title="{{ $n }} {{ $n === 1 ? 'estrella' : 'estrellas' }}">
                    <svg class="size-9" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.8l2.85 5.78 6.38.93-4.62 4.5 1.09 6.35L12 17.36l-5.7 3 1.09-6.35-4.62-4.5 6.38-.93z"/></svg>
                    <span class="sr-only">{{ $n }} {{ $n === 1 ? 'estrella' : 'estrellas' }}</span>
                </label>
            @endforeach
        </div>
        <span id="texto-calificacion" class="text-sm font-medium text-stone-500">Sin calificar</span>
    </div>
    <x-error campo="calificacion" />
</fieldset>
