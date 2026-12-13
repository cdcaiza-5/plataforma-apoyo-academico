@extends('layouts.app')

@php $editando = $materia->exists; @endphp

@section('titulo', $editando ? 'Editar materia' : 'Nueva materia')

@section('contenido')
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <a href="{{ route('admin.materias.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-stone-500 hover:text-stone-800">
            <x-icono nombre="flecha-izq" class="size-4" /> Materias
        </a>
        <h1 class="mt-3 titulo-pagina">{{ $editando ? 'Editar materia' : 'Registrar materia' }}</h1>
        <p class="mt-1 text-stone-500">El nombre y el código deben ser únicos dentro del catálogo.</p>

        <form method="POST" action="{{ $editando ? route('admin.materias.update', $materia) : route('admin.materias.store') }}" class="tarjeta mt-8 space-y-6 p-6 sm:p-8">
            @csrf
            @if ($editando) @method('PUT') @endif

            <div class="grid gap-6 sm:grid-cols-[1fr_12rem]">
                <div>
                    <label for="nombre" class="etiqueta">Nombre de la materia</label>
                    <input id="nombre" name="nombre" value="{{ old('nombre', $materia->nombre) }}" required maxlength="120" autofocus
                        placeholder="p. ej. Aplicaciones Distribuidas" @class(['campo', 'campo-error' => $errors->has('nombre')])>
                    <x-error campo="nombre" />
                </div>
                <div>
                    <label for="codigo" class="etiqueta">Código <span class="font-normal text-stone-400">(opcional)</span></label>
                    <input id="codigo" name="codigo" value="{{ old('codigo', $materia->codigo) }}" maxlength="20"
                        placeholder="p. ej. ISWZ3104" @class(['campo font-mono uppercase', 'campo-error' => $errors->has('codigo')])>
                    <x-error campo="codigo" />
                </div>
                <div class="sm:col-span-2">
                    <div class="flex items-end justify-between">
                        <label for="descripcion" class="etiqueta">Descripción <span class="font-normal text-stone-400">(opcional)</span></label>
                        <span id="contador-descripcion" class="mb-1.5 text-xs text-stone-400 tabular-nums"></span>
                    </div>
                    <textarea id="descripcion" name="descripcion" rows="4" maxlength="2000" data-contador="contador-descripcion"
                        placeholder="Contenidos principales, prerrequisitos…" @class(['campo', 'campo-error' => $errors->has('descripcion')])>{{ old('descripcion', $materia->descripcion) }}</textarea>
                    <x-error campo="descripcion" />
                </div>
            </div>

            <div>
                <label for="semestre" class="etiqueta">Semestre</label>
                <select id="semestre" name="semestre" class="campo" required>
                    <option value="">Selecciona un semestre</option>
                    @foreach (range(1, 8) as $periodo)
                        <option value="{{ $periodo }}" @selected((int) old('semestre', $materia->semestre) === $periodo)>Semestre {{ $periodo }}</option>
                    @endforeach
                </select>
                <x-error campo="semestre" />
            </div>
            <input type="hidden" name="plan_enviado" value="1">
            @foreach (['prerrequisitos' => 'Debe aprobar antes', 'habilita' => 'Materias que habilita'] as $campo => $titulo)
                @php $elegidas = array_map('intval', (array) (old('plan_enviado') ? old($campo, []) : ($editando ? $materia->{$campo}()->pluck('materias.id')->all() : []))); @endphp
                <fieldset class="min-w-0">
                    <legend class="etiqueta">{{ $titulo }}</legend>
                    <div class="grid max-h-48 grid-cols-1 gap-2 overflow-y-auto rounded border border-stone-200 p-3 sm:grid-cols-2">
                        @foreach ($opcionesMalla as $opcion)
                            <label class="flex items-start gap-2 text-sm">
                                <input type="checkbox" name="{{ $campo }}[]" value="{{ $opcion->id }}" class="mt-1 accent-marca-700" @checked(in_array($opcion->id, $elegidas, true))>
                                <span>{{ $opcion->semestre }} · {{ $opcion->nombre }}</span>
                            </label>
                        @endforeach
                    </div>
                    <x-error :campo="$campo" />
                    <x-error :campo="$campo.'.*'" />
                </fieldset>
            @endforeach

            <fieldset class="min-w-0">
                <legend class="etiqueta">Profesores que la dictan</legend>
                @if ($profesores->isEmpty())
                    <p class="ayuda">Aún no hay profesores registrados. <a href="{{ route('admin.profesores.create') }}" class="enlace">Registrar uno</a>.</p>
                @else
                    <div class="mt-1 grid max-h-72 grid-cols-1 gap-2 overflow-y-auto rounded border border-stone-200 p-3 sm:grid-cols-2">
                        @foreach ($profesores as $profesor)
                            <label class="flex min-w-0 cursor-pointer items-center gap-3 rounded-lg px-2.5 py-2 text-sm hover:bg-stone-50 has-checked:bg-marca-50">
                                <input type="checkbox" name="profesores[]" value="{{ $profesor->id }}" class="size-4 rounded accent-marca-700"
                                    @checked(in_array($profesor->id, array_map('intval', $seleccionados), true))>
                                <x-avatar :nombre="$profesor->nombre" tamano="sm" />
                                <span class="min-w-0 flex-1 truncate font-medium text-stone-800">
                                    {{ $profesor->nombre }}@unless ($profesor->activo) <span class="text-xs font-normal text-stone-500">· inactivo</span>@endunless
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif
                <x-error campo="profesores" />
            </fieldset>

            <div class="flex flex-col-reverse gap-3 border-t border-stone-100 pt-6 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.materias.index') }}" class="btn-secundario">Cancelar</a>
                <button class="btn-primario"><x-icono nombre="check" class="size-4" /> {{ $editando ? 'Guardar cambios' : 'Registrar materia' }}</button>
            </div>
        </form>
    </div>
@endsection
