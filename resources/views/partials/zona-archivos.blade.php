{{-- Campo de adjuntos (RF-10). Opcional: $obligatorio (bool) --}}
@php $obligatorio = $obligatorio ?? false; @endphp

<div data-archivos>
    <span class="etiqueta">Archivos adjuntos {{ $obligatorio ? '' : '(opcional)' }}</span>
    <label data-zona class="relative flex cursor-pointer flex-col items-center rounded-2xl border-2 border-dashed border-stone-300 bg-stone-50/70 px-5 py-7 text-center transition hover:border-marca-400 hover:bg-marca-50/50">
        <input type="file" name="archivos[]" multiple @required($obligatorio)
            accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
            class="absolute inset-0 size-full cursor-pointer opacity-0">
        <span class="mb-3 inline-flex size-11 items-center justify-center rounded-2xl bg-white text-marca-700 shadow-suave">
            <x-icono nombre="subir" class="size-5" />
        </span>
        <span class="text-sm font-semibold text-stone-800">Arrastra tus archivos o haz clic para elegirlos</span>
        <span class="mt-1 text-xs text-stone-500">PDF, JPG o PNG · hasta 10 MB cada uno · máximo 5 archivos</span>
    </label>
    <ul data-lista class="mt-3 space-y-2"></ul>
    <x-error campo="archivos" />
    @foreach ($errors->get('archivos.*') as $mensajes)
        @foreach ($mensajes as $mensaje)
            <p class="error"><x-icono nombre="alerta" class="mt-px size-3.5" />{{ $mensaje }}</p>
        @endforeach
    @endforeach
</div>
