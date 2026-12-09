@props(['valor' => 0, 'tamano' => 'md', 'conDatos' => false])

@php
    $clase = ['sm' => 'size-3.5', 'md' => 'size-4.5', 'lg' => 'size-6', 'xl' => 'size-7'][$tamano] ?? 'size-4.5';
    $porcentaje = max(0, min(100, ((float) $valor / 5) * 100));
@endphp

{{-- Dos filas superpuestas: gris de fondo y ámbar recortada al porcentaje (admite medias estrellas). --}}
<span {{ $attributes->merge(['class' => 'relative inline-flex shrink-0 align-middle']) }} role="img"
    aria-label="{{ number_format((float) $valor, 1) }} de 5 estrellas">
    <span class="flex gap-px text-ambar-vacio">
        @for ($i = 0; $i < 5; $i++)
            <svg class="{{ $clase }}" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.8l2.85 5.78 6.38.93-4.62 4.5 1.09 6.35L12 17.36l-5.7 3 1.09-6.35-4.62-4.5 6.38-.93z"/></svg>
        @endfor
    </span>
    <span class="absolute inset-y-0 left-0 flex gap-px overflow-hidden text-ambar" style="width: {{ $porcentaje }}%"
        @if ($conDatos) data-promedio-estrellas @endif>
        @for ($i = 0; $i < 5; $i++)
            <svg class="{{ $clase }} shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.8l2.85 5.78 6.38.93-4.62 4.5 1.09 6.35L12 17.36l-5.7 3 1.09-6.35-4.62-4.5 6.38-.93z"/></svg>
        @endfor
    </span>
</span>
