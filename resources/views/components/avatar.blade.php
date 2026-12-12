@props(['nombre' => '', 'anonimo' => false, 'tamano' => 'md', 'foto' => null])

@php
    $medidas = ['sm' => 'size-7 text-xs', 'md' => 'size-9 text-sm', 'lg' => 'size-12 text-lg', 'xl' => 'size-14 text-xl'][$tamano] ?? 'size-9 text-sm';
    $palabras = preg_split('/[\s._-]+/', trim((string) $nombre)) ?: [''];
    $iniciales = mb_strtoupper(mb_substr($palabras[0] ?? '', 0, 1).mb_substr($palabras[1] ?? '', 0, 1));
    // Neutro para todos: iniciales sobre papel, sin colores por persona.
    $base = "$medidas inline-flex shrink-0 items-center justify-center rounded-md border font-semibold";
@endphp

@if ($anonimo)
    <span {{ $attributes->merge(['class' => "$base border-dashed border-stone-300 bg-stone-50 text-stone-500"]) }}
        title="Estudiante anónimo">
        <x-icono nombre="ojo-tachado" class="size-1/2" />
    </span>
@elseif ($foto)
    <img src="{{ $foto }}" alt="" loading="lazy" {{ $attributes->merge(['class' => "$base border-stone-200 object-cover"]) }}>
@else
    <span {{ $attributes->merge(['class' => "$base border-stone-200 bg-stone-100 text-stone-700"]) }}
        aria-hidden="true">{{ $iniciales }}</span>
@endif
