@extends('layouts.app')

@php $editando = $profesor->exists; @endphp

@section('titulo', $editando ? 'Editar profesor' : 'Nuevo profesor')

@section('contenido')
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <a href="{{ route('admin.profesores.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-stone-500 hover:text-stone-800">
            <x-icono nombre="flecha-izq" class="size-4" /> Profesores
        </a>
        <h1 class="mt-3 titulo-pagina">{{ $editando ? 'Editar profesor' : 'Registrar profesor' }}</h1>
        <p class="mt-1 text-stone-500">El nombre debe ser único: la plataforma no admite fichas duplicadas.</p>

        <form method="POST" action="{{ $editando ? route('admin.profesores.update', $profesor) : route('admin.profesores.store') }}" class="tarjeta mt-8 space-y-6 p-6 sm:p-8">
            @csrf
            @if ($editando) @method('PUT') @endif

            <div class="grid gap-6 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="nombre" class="etiqueta">Nombre completo</label>
                    <input id="nombre" name="nombre" value="{{ old('nombre', $profesor->nombre) }}" required maxlength="120" autofocus
                        placeholder="p. ej. Ing. Ana María Torres" @class(['campo', 'campo-error' => $errors->has('nombre')])>
                    <x-error campo="nombre" />
                </div>
                <div class="sm:col-span-2">
                    <label for="departamento" class="etiqueta">Departamento <span class="font-normal text-stone-400">(opcional)</span></label>
                    <input id="departamento" name="departamento" value="{{ old('departamento', $profesor->departamento) }}" maxlength="120"
                        placeholder="p. ej. Ciencias de la Computación" @class(['campo', 'campo-error' => $errors->has('departamento')])>
                    <x-error campo="departamento" />
                </div>
                <div class="sm:col-span-2">
                    <div class="flex items-end justify-between">
                        <label for="descripcion" class="etiqueta">Descripción <span class="font-normal text-stone-400">(opcional)</span></label>
                        <span id="contador-descripcion" class="mb-1.5 text-xs text-stone-400 tabular-nums"></span>
                    </div>
                    <textarea id="descripcion" name="descripcion" rows="4" maxlength="2000" data-contador="contador-descripcion"
                        placeholder="Áreas de especialidad, horarios de tutoría…" @class(['campo', 'campo-error' => $errors->has('descripcion')])>{{ old('descripcion', $profesor->descripcion) }}</textarea>
                    <x-error campo="descripcion" />
                </div>
            </div>

            <fieldset class="min-w-0">
                <legend class="etiqueta">Materias que dicta</legend>
                @if ($materias->isEmpty())
                    <p class="ayuda">Aún no hay materias registradas. <a href="{{ route('admin.materias.create') }}" class="enlace">Registrar una</a>.</p>
                @else
                    <div class="mt-1 grid max-h-72 grid-cols-1 gap-2 overflow-y-auto rounded border border-stone-200 p-3 sm:grid-cols-2">
                        @foreach ($materias as $materia)
                            <label class="flex min-w-0 cursor-pointer items-center gap-3 rounded-lg px-2.5 py-2 text-sm hover:bg-stone-50 has-checked:bg-marca-50">
                                <input type="checkbox" name="materias[]" value="{{ $materia->id }}" class="size-4 rounded accent-marca-700"
                                    @checked(in_array($materia->id, array_map('intval', $seleccionadas), true))>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-medium text-stone-800 sm:truncate">{{ $materia->nombre }}</span>
                                    <span class="text-xs text-stone-500">{{ $materia->codigo ?? 'Sin código' }}@unless ($materia->activo) · inactiva @endunless</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif
                <x-error campo="materias" />
            </fieldset>

            <div class="flex flex-col-reverse gap-3 border-t border-stone-100 pt-6 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.profesores.index') }}" class="btn-secundario">Cancelar</a>
                <button class="btn-primario"><x-icono nombre="check" class="size-4" /> {{ $editando ? 'Guardar cambios' : 'Registrar profesor' }}</button>
            </div>
        </form>
    </div>
@endsection
