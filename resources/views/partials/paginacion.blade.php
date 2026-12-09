@if ($paginator->hasPages())
    <nav class="mt-8 flex items-center justify-between gap-3" aria-label="Paginación">
        @if ($paginator->onFirstPage())
            <span class="btn-secundario pointer-events-none opacity-50"><x-icono nombre="flecha-izq" class="size-4" /> Anterior</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-secundario"><x-icono nombre="flecha-izq" class="size-4" /> Anterior</a>
        @endif

        <p class="text-sm text-stone-500">Página <span class="font-semibold text-stone-800">{{ $paginator->currentPage() }}</span> de {{ $paginator->lastPage() }}</p>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-secundario">Siguiente <x-icono nombre="flecha-der" class="size-4" /></a>
        @else
            <span class="btn-secundario pointer-events-none opacity-50">Siguiente <x-icono nombre="flecha-der" class="size-4" /></span>
        @endif
    </nav>
@endif
