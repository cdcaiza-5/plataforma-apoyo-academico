@extends('layouts.app')

@section('titulo', 'Editar reseña')

@section('contenido')
    @php $objetivo = $resena->objetivo(); @endphp
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <a href="{{ $objetivo->urlFicha() }}#resena-{{ $resena->id }}" class="inline-flex items-center gap-1.5 text-sm text-stone-500 hover:text-stone-800">
            <x-icono nombre="flecha-izq" class="size-4" /> Volver a {{ $objetivo->nombre }}
        </a>
        <h1 class="mt-3 text-3xl font-bold tracking-tight text-stone-900">Editar reseña</h1>
        <p class="mt-1 text-stone-500">
            Sobre <span class="font-semibold text-stone-800">{{ $objetivo->nombre }}</span>
            · publicada <x-fecha :valor="$resena->created_at" />
            @if ($resena->anonima) · <span class="insignia bg-stone-100 text-stone-600">Anónima</span> @endif
        </p>

        <form method="POST" action="{{ route('resenas.update', $resena) }}" class="tarjeta mt-8 space-y-7 p-6 sm:p-8">
            @csrf
            @method('PUT')

            @include('partials.selector-estrellas', ['valor' => $resena->calificacion])

            <div>
                <div class="flex items-end justify-between">
                    <label for="texto" class="etiqueta">Tu reseña</label>
                    <span id="contador-texto" class="mb-1.5 text-xs text-stone-400 tabular-nums"></span>
                </div>
                <textarea id="texto" name="texto" rows="8" required minlength="10" maxlength="3000" data-contador="contador-texto"
                    @class(['campo leading-relaxed', 'campo-error' => $errors->has('texto')])>{{ old('texto', $resena->texto) }}</textarea>
                <x-error campo="texto" />
            </div>

            <p class="flex items-start gap-2 text-xs text-stone-500">
                <x-icono nombre="alerta" class="size-4 text-stone-400" />
                Al guardar, el promedio de {{ $objetivo->nombre }} se recalcula con tu nueva calificación.
            </p>

            <div class="flex flex-col-reverse gap-3 border-t border-stone-100 pt-6 sm:flex-row sm:justify-end">
                <a href="{{ $objetivo->urlFicha() }}#resena-{{ $resena->id }}" class="btn-secundario">Cancelar</a>
                <button class="btn-primario">Guardar cambios</button>
            </div>
        </form>
    </div>
@endsection
