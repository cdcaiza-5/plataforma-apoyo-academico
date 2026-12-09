{{-- Ventana para reportar contenido (RF-13). Requiere: $tipo ('resena'|'comentario'), $id --}}
<details class="relative" data-desplegable>
    <summary class="btn-fantasma btn-chico" title="Reportar contenido inapropiado">
        <x-icono nombre="bandera" class="size-4" /><span class="sr-only">Reportar</span>
    </summary>
    <form method="POST" action="{{ route('reportes.store') }}"
        class="absolute right-0 z-20 mt-2 w-[min(18rem,calc(100vw-2.5rem))] animate-aparecer space-y-3 rounded-2xl border border-stone-200 bg-white p-4 text-left shadow-elevada">
        @csrf
        <input type="hidden" name="tipo" value="{{ $tipo }}">
        <input type="hidden" name="id" value="{{ $id }}">
        <div>
            <p class="text-sm font-semibold text-stone-900">Reportar {{ $tipo === 'resena' ? 'reseña' : 'comentario' }}</p>
            <p class="text-xs text-stone-500">Un administrador lo revisará.</p>
        </div>
        <label class="block">
            <span class="sr-only">Motivo</span>
            <select name="motivo" class="campo py-2" required>
                <option value="" disabled selected>Elige un motivo…</option>
                @foreach (\App\Enums\MotivoReporte::cases() as $motivo)
                    <option value="{{ $motivo->value }}">{{ $motivo->etiqueta() }}</option>
                @endforeach
            </select>
        </label>
        <label class="block">
            <span class="sr-only">Detalle</span>
            <textarea name="detalle" rows="2" maxlength="500" class="campo py-2" placeholder="Detalle (opcional)"></textarea>
        </label>
        <button class="btn-peligro btn-chico w-full">Enviar reporte</button>
    </form>
</details>
