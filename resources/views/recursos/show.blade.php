@extends('layouts.app')

@section('titulo', $recurso->titulo)

@section('contenido')
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <nav class="mb-4 text-sm text-stone-500" aria-label="Ruta">
            <a href="{{ route('materias.index') }}" class="hover:text-stone-800">Materias</a>
            <span class="mx-1.5">/</span>
            <a href="{{ route('materias.show', [$recurso->materia, 'pestana' => 'recursos']) }}" class="hover:text-stone-800">{{ $recurso->materia->nombre }}</a>
            <span class="mx-1.5">/</span>
            <span class="text-stone-800">Recurso</span>
        </nav>

        @include('partials.recurso', ['recurso' => $recurso, 'favoritos' => $esFavorito ? [$recurso->id] : [], 'mostrarMateria' => true])

        @activo
            @if ($recurso->esDe(auth()->user()) || auth()->user()->esAdministrador())
                <form method="POST" action="{{ route('recursos.destroy', $recurso) }}" class="mt-4 flex justify-end"
                    data-confirmar="¿Eliminar este recurso y sus archivos? Esta acción no se puede deshacer.">
                    @csrf
                    @method('DELETE')
                    <button class="btn-secundario text-rose-700 hover:border-rose-300 hover:bg-rose-50">
                        <x-icono nombre="papelera" class="size-4" /> Eliminar recurso
                    </button>
                </form>
            @endif
        @endactivo
    </div>
@endsection
