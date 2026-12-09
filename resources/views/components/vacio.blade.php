@props(['icono' => 'carpeta', 'titulo'])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center rounded-md border border-dashed border-stone-300 bg-white px-6 py-12 text-center']) }}>
    <span class="mb-4 inline-flex size-12 items-center justify-center rounded-md border border-dashed border-stone-300 text-stone-500">
        <x-icono :nombre="$icono" class="size-6" />
    </span>
    <p class="font-serif text-xl font-semibold text-stone-900">{{ $titulo }}</p>
    @if ($slot->isNotEmpty())
        <div class="mt-1 max-w-md text-sm text-stone-500">{{ $slot }}</div>
    @endif
</div>
