{{-- Ventana para reportar contenido (RF-13). Requiere: $tipo ('resena'|'comentario'|'mensaje'), $id --}}
<details class="relative" data-desplegable>
    <summary class="btn-fantasma btn-chico" title="Reportar contenido inapropiado">
        <x-icono nombre="bandera" class="size-4" /><span @class(['sr-only' => $tipo === 'comentario'])>Reportar</span>
    </summary>
    <form method="POST" action="{{ route('reportes.store') }}"
        @class([
            'mt-1 space-y-3 rounded-md border border-stone-200 bg-white p-4 text-left',
            'absolute right-0 z-20 w-[min(18rem,calc(100vw-2.5rem))] animate-aparecer shadow-menu' => $tipo !== 'mensaje',
        ])>
        @csrf
        <input type="hidden" name="tipo" value="{{ $tipo }}">
        <input type="hidden" name="id" value="{{ $id }}">
        <div>
            <p class="text-sm font-semibold text-stone-900">Reportar {{ $tipo === 'resena' ? 'reseña' : $tipo }}</p>
            <p class="text-xs text-stone-500">
                {{ $tipo === 'mensaje' ? 'Un administrador podrá revisar este mensaje y sus adjuntos' : 'Un administrador lo revisará' }}
                según las <a href="{{ route('normas') }}" class="enlace">normas de la comunidad</a>.
            </p>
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
        @if ($tipo === 'mensaje')
            <div class="space-y-1.5">
                <label class="flex items-start gap-2 text-sm text-stone-700">
                    <input type="checkbox" name="ocultar" value="1" checked class="mt-0.5 accent-marca-700">
                    Ocultar este mensaje en mi chat
                </label>
                <label class="flex items-start gap-2 text-sm text-stone-700">
                    <input type="checkbox" name="bloquear" value="1" class="mt-0.5 accent-marca-700">
                    Bloquear a este contacto
                </label>
            </div>
        @endif
        <button class="btn-peligro btn-chico w-full">Enviar reporte</button>
    </form>
</details>
