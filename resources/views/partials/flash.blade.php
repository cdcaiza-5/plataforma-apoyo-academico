@php
    $mensajes = array_filter([
        'exito' => session('exito'),
        'error' => session('error'),
    ]);
@endphp

@if ($mensajes || $errors->any())
    <div class="mx-auto mt-5 max-w-6xl space-y-2 px-4 sm:px-6">
        @foreach ($mensajes as $tipo => $texto)
            <div data-flash role="{{ $tipo === 'error' ? 'alert' : 'status' }}"
                @class([
                    'flex animate-aparecer items-start gap-3 rounded-xl border px-4 py-3 text-sm font-medium transition-opacity duration-500',
                    'border-marca-200 bg-marca-50 text-marca-900' => $tipo === 'exito',
                    'border-rose-200 bg-rose-50 text-rose-800' => $tipo === 'error',
                ])>
                <x-icono :nombre="$tipo === 'exito' ? 'check' : 'alerta'" class="mt-px size-4.5" />
                <p class="flex-1">{{ $texto }}</p>
                <button type="button" data-cerrar class="-m-1 rounded-lg p-1 opacity-60 hover:opacity-100" aria-label="Cerrar">
                    <x-icono nombre="x" class="size-4" />
                </button>
            </div>
        @endforeach

        @if ($errors->any() && ! session('error'))
            <div role="alert" class="flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                <x-icono nombre="alerta" class="mt-px size-4.5" />
                <p>Revisa los campos marcados: {{ $errors->count() === 1 ? 'hay un dato' : 'hay '.$errors->count().' datos' }} por corregir.</p>
            </div>
        @endif
    </div>
@endif
