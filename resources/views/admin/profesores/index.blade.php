@extends('layouts.app')

@section('titulo', 'Profesores · Administración')

@section('contenido')
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
        @include('admin.nav', [
            'titulo' => 'Profesores',
            'subtitulo' => 'Registra docentes, asígnales materias y desactívalos cuando ya no dicten clases.',
            'accionUrl' => route('admin.profesores.create'),
            'accionTexto' => 'Nuevo profesor',
        ])

        <form method="GET" class="mt-6 flex max-w-md gap-2" role="search">
            <label class="relative flex-1">
                <span class="sr-only">Buscar profesor</span>
                <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-stone-400" />
                <input type="search" name="q" value="{{ $q }}" placeholder="Buscar por nombre…" class="campo pl-9">
            </label>
            <button class="btn-secundario">Buscar</button>
        </form>

        @if ($profesores->isEmpty())
            <x-vacio icono="usuarios" :titulo="$q !== '' ? 'Ningún profesor coincide con «'.$q.'»' : 'No hay profesores registrados'" class="mt-6" />
        @else
            <div class="tarjeta relative mt-6 overflow-x-auto">
                <table class="w-full min-w-[40rem] text-left text-sm">
                    <thead class="border-b border-stone-200 bg-stone-50 text-xs font-semibold tracking-wide text-stone-500 uppercase">
                        <tr>
                            <th class="px-5 py-3">Profesor</th>
                            <th class="px-5 py-3">Materias</th>
                            <th class="px-5 py-3">Calificación</th>
                            <th class="px-5 py-3">Estado</th>
                            <th class="px-5 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($profesores as $profesor)
                            <tr @class(['bg-stone-50/60' => ! $profesor->activo])>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <x-avatar :nombre="$profesor->nombre" tamano="md" />
                                        <div class="min-w-0">
                                            <a href="{{ $profesor->urlFicha() }}" class="font-semibold text-stone-900 hover:text-marca-800">{{ $profesor->nombre }}</a>
                                            <p class="truncate text-xs text-stone-500">{{ $profesor->departamento ?? 'Sin departamento' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-stone-600 tabular-nums">{{ $profesor->materias_count }}</td>
                                <td class="px-5 py-3.5">
                                    @if ($profesor->tieneCalificaciones())
                                        <span class="flex items-center gap-1.5 font-semibold text-stone-800"><x-icono nombre="estrella" class="size-4 text-amber-400" /> {{ $profesor->promedioTexto() }}</span>
                                        <span class="text-xs text-stone-500">{{ $profesor->total_resenas }} reseñas</span>
                                    @else
                                        <span class="text-xs text-stone-400">Sin calificaciones</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <span @class(['insignia', 'bg-marca-50 text-marca-800' => $profesor->activo, 'bg-stone-200 text-stone-600' => ! $profesor->activo])>
                                        {{ $profesor->activo ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('admin.profesores.edit', $profesor) }}" class="btn-secundario btn-chico"><x-icono nombre="lapiz" class="size-3.5" /> Editar</a>
                                        <form method="POST" action="{{ route('admin.profesores.estado', $profesor) }}"
                                            data-confirmar="{{ $profesor->activo ? '¿Desactivar a '.$profesor->nombre.'? Sus reseñas se conservan, pero no podrá recibir nuevas.' : '¿Reactivar a '.$profesor->nombre.'?' }}">
                                            @csrf
                                            @method('PATCH')
                                            <button @class(['btn-secundario btn-chico', 'text-rose-700' => $profesor->activo])>
                                                <x-icono nombre="encendido" class="size-3.5" /> {{ $profesor->activo ? 'Desactivar' : 'Activar' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $profesores->links('partials.paginacion') }}
        @endif
    </div>
@endsection
