{{-- Aviso que muestra el JavaScript cuando llega un evento por WebSocket. --}}
<div data-novedades class="hidden animate-aparecer">
    <div class="flex flex-wrap items-center gap-3 rounded-xl border border-marca-200 bg-marca-50 px-4 py-3 text-sm text-marca-900">
        <x-icono nombre="rayo" class="size-4" />
        <span data-novedades-texto class="flex-1 font-medium"></span>
        <a href="{{ request()->fullUrl() }}" class="btn-primario btn-chico">Actualizar</a>
    </div>
</div>
