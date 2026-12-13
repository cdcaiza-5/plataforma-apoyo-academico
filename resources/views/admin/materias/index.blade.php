@extends('layouts.app')

@section('titulo', 'Materias · Administración')

@section('contenido')
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
        @include('admin.nav', [
            'titulo' => 'Materias',
            'subtitulo' => 'Mantén el catálogo de asignaturas y los docentes que las dictan.',
            'accionUrl' => route('admin.materias.create'),
            'accionTexto' => 'Nueva materia',
        ])

        <form method="GET" class="mt-6 flex max-w-md gap-2" role="search">
            <label class="relative flex-1">
                <span class="sr-only">Buscar materia</span>
                <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-stone-400" />
                <input type="search" name="q" value="{{ $q }}" placeholder="Buscar por nombre…" class="campo pl-9">
            </label>
            <button class="btn-secundario">Buscar</button>
        </form>

        @if ($materias->isEmpty())
            <x-vacio icono="libro" :titulo="$q !== '' ? 'Ninguna materia coincide con «'.$q.'»' : 'No hay materias registradas'" class="mt-6" />
        @else
            <div class="tarjeta relative mt-6 overflow-x-auto">
                <table class="w-full min-w-[44rem] text-left text-sm">
                    <thead class="border-b border-stone-200 bg-stone-50 text-xs font-semibold tracking-wide text-stone-500 uppercase">
                        <tr>
                            <th class="px-5 py-3">Materia</th>
                            <th class="px-5 py-3">Profesores</th>
                            <th class="px-5 py-3">Recursos</th>
                            <th class="px-5 py-3">Calificación</th>
                            <th class="px-5 py-3">Estado</th>
                            <th class="px-5 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($materias as $materia)
                            <tr @class(['bg-stone-50/60' => ! $materia->activo])>
                                <td class="px-5 py-3.5">
                                    <a href="{{ $materia->urlFicha() }}" class="font-semibold text-stone-900 hover:text-marca-800">{{ $materia->nombre }}</a>
                                    <p class="font-mono text-xs text-stone-500">{{ $materia->codigo ?? 'Sin código' }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-stone-600 tabular-nums">{{ $materia->profesores_count }}</td>
                                <td class="px-5 py-3.5 text-stone-600 tabular-nums">{{ $materia->recursos_count }}</td>
                                <td class="px-5 py-3.5">
                                    @if ($materia->tieneCalificaciones())
                                        <span class="flex items-center gap-1.5 font-semibold text-stone-800"><x-icono nombre="estrella" class="size-4 text-amber-400" /> {{ $materia->promedioTexto() }}</span>
                                        <span class="text-xs text-stone-500">{{ $materia->total_resenas }} reseñas</span>
                                    @else
                                        <span class="text-xs text-stone-400">Sin calificaciones</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <span @class(['insignia', 'bg-marca-50 text-marca-800' => $materia->activo, 'bg-stone-200 text-stone-600' => ! $materia->activo])>
                                        {{ $materia->activo ? 'Activa' : 'Inactiva' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('admin.materias.edit', $materia) }}" class="btn-secundario btn-chico"><x-icono nombre="lapiz" class="size-3.5" /> Editar</a>
                                        <form method="POST" action="{{ route('admin.materias.estado', $materia) }}"
                                            data-confirmar="{{ $materia->activo ? '¿Desactivar '.$materia->nombre.'? Sus reseñas y recursos se conservan, pero no podrá recibir nuevos.' : '¿Reactivar '.$materia->nombre.'?' }}">
                                            @csrf
                                            @method('PATCH')
                                            <button @class(['btn-secundario btn-chico', 'text-rose-700' => $materia->activo])>
                                                <x-icono nombre="encendido" class="size-3.5" /> {{ $materia->activo ? 'Desactivar' : 'Activar' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $materias->links('partials.paginacion') }}
        @endif
    </div>
@endsection
