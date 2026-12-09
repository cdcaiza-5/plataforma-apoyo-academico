@extends('layouts.app')

@section('titulo', 'Compartir recurso')

@section('contenido')
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <h1 class="text-3xl font-bold tracking-tight text-stone-900">Compartir un recurso</h1>
        <p class="mt-1 text-stone-500">Apuntes, guías, ejercicios resueltos o diagramas que ayuden a estudiar una materia.</p>

        <form method="POST" action="{{ route('recursos.store') }}" enctype="multipart/form-data" class="tarjeta mt-8 space-y-6 p-6 sm:p-8">
            @csrf

            <div>
                <label for="materia_id" class="etiqueta">Materia</label>
                <select id="materia_id" name="materia_id" required @class(['campo', 'campo-error' => $errors->has('materia_id')])>
                    <option value="" disabled @selected(! $preseleccion)>Selecciona una materia…</option>
                    @foreach ($materias as $materia)
                        <option value="{{ $materia->id }}" @selected($preseleccion === $materia->id)>
                            {{ $materia->nombre }}{{ $materia->codigo ? ' ('.$materia->codigo.')' : '' }}
                        </option>
                    @endforeach
                </select>
                <x-error campo="materia_id" />
            </div>

            <div>
                <label for="titulo" class="etiqueta">Título</label>
                <input id="titulo" name="titulo" value="{{ old('titulo') }}" required maxlength="150"
                    @class(['campo', 'campo-error' => $errors->has('titulo')]) placeholder="p. ej. Resumen del segundo parcial">
                <x-error campo="titulo" />
            </div>

            <div>
                <label for="descripcion" class="etiqueta">Descripción <span class="font-normal text-stone-400">(opcional)</span></label>
                <textarea id="descripcion" name="descripcion" rows="3" maxlength="2000"
                    @class(['campo', 'campo-error' => $errors->has('descripcion')]) placeholder="¿Qué contiene y para qué sirve?">{{ old('descripcion') }}</textarea>
                <x-error campo="descripcion" />
            </div>

            @include('partials.zona-archivos', ['obligatorio' => true])

            <div class="flex flex-col-reverse gap-3 border-t border-stone-100 pt-6 sm:flex-row sm:justify-end">
                <a href="{{ url()->previous() }}" class="btn-secundario">Cancelar</a>
                <button class="btn-primario">Publicar recurso</button>
            </div>
        </form>
    </div>
@endsection
