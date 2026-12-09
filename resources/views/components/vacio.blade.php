@props(['icono' => 'carpeta', 'titulo'])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center rounded-2xl border border-dashed border-stone-300 bg-white/60 px-6 py-12 text-center']) }}>
    <span class="mb-4 inline-flex size-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-500">
        <x-icono :nombre="$icono" class="size-6" />
    </span>
    <p class="font-semibold text-stone-900">{{ $titulo }}</p>
    @if ($slot->isNotEmpty())
        <div class="mt-1 max-w-md text-sm text-stone-500">{{ $slot }}</div>
    @endif
</div>
