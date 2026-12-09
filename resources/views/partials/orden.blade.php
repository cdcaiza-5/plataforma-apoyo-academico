{{-- Selector de ordenamiento (RF-16). Requiere: $orden; opcional: $extra (parámetros a conservar) --}}
<form method="GET" class="flex items-center gap-2">
    @foreach ($extra ?? [] as $nombre => $valor)
        <input type="hidden" name="{{ $nombre }}" value="{{ $valor }}">
    @endforeach
    <label for="orden" class="flex items-center gap-1.5 text-sm text-stone-500">
        <x-icono nombre="ordenar" class="size-4" /> <span class="hidden sm:inline">Ordenar por</span>
    </label>
    <select id="orden" name="orden" class="campo w-auto py-1.5 pr-8" onchange="this.form.submit()">
        @foreach (\App\Enums\OrdenResenas::cases() as $opcion)
            <option value="{{ $opcion->value }}" @selected($opcion === $orden)>{{ $opcion->etiqueta() }}</option>
        @endforeach
    </select>
    <noscript><button class="btn-secundario btn-chico">Aplicar</button></noscript>
</form>
