{{-- Aviso que muestra el JavaScript cuando llega un evento por WebSocket. --}}
<div data-novedades class="hidden animate-aparecer">
    <div class="mb-5 flex flex-wrap items-center gap-x-2.5 gap-y-1 border-l-3 border-marca-600 bg-marca-50 py-2 pr-3 pl-3 text-sm text-marca-900" role="status">
        <span class="size-2 animate-pulse rounded-full bg-marca-500" aria-hidden="true"></span>
        <span data-novedades-texto class="flex-1 font-medium"></span>
        <a href="{{ request()->fullUrl() }}" class="btn-secundario btn-chico">Actualizar</a>
    </div>
</div>
