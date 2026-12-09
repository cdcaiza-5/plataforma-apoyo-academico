@props(['nombre' => '', 'anonimo' => false, 'tamano' => 'md'])

@php
    $medidas = ['sm' => 'size-7 text-xs', 'md' => 'size-9 text-sm', 'lg' => 'size-12 text-base', 'xl' => 'size-20 text-2xl'][$tamano] ?? 'size-9 text-sm';
    $colores = [
        'bg-marca-100 text-marca-800', 'bg-sky-100 text-sky-800', 'bg-violet-100 text-violet-800',
        'bg-amber-100 text-amber-800', 'bg-rose-100 text-rose-800', 'bg-teal-100 text-teal-800',
        'bg-indigo-100 text-indigo-800', 'bg-lime-100 text-lime-800',
    ];
    $color = $colores[crc32((string) $nombre) % count($colores)];
    $palabras = preg_split('/[\s._-]+/', trim((string) $nombre)) ?: [''];
    $iniciales = mb_strtoupper(mb_substr($palabras[0] ?? '', 0, 1).mb_substr($palabras[1] ?? '', 0, 1));
@endphp

@if ($anonimo)
    <span {{ $attributes->merge(['class' => "$medidas inline-flex shrink-0 items-center justify-center rounded-full bg-stone-200 text-stone-500"]) }}
        title="Estudiante anónimo">
        <x-icono nombre="ojo-tachado" class="size-1/2" />
    </span>
@else
    <span {{ $attributes->merge(['class' => "$medidas $color inline-flex shrink-0 items-center justify-center rounded-full font-semibold"]) }}
        aria-hidden="true">{{ $iniciales }}</span>
@endif
