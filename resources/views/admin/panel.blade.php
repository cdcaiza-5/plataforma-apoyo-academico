@extends('layouts.app')

@section('titulo', 'Administración')

@section('contenido')
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
        @include('admin.nav', ['titulo' => 'Panel de control', 'subtitulo' => 'Estado general de la plataforma y reportes que esperan revisión.'])

        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <a href="{{ route('admin.reportes.index') }}" @class([
                'tarjeta group p-5 transition',
                'border-rose-200 bg-rose-50/60' => $pendientes > 0,
            ])>
                <p class="flex items-center justify-between text-sm font-medium text-stone-600">
                    Reportes pendientes <x-icono nombre="bandera" @class(['size-5', 'text-rose-600' => $pendientes > 0, 'text-stone-400' => $pendientes === 0]) />
                </p>
                <p @class(['mt-2 font-serif text-3xl font-semibold tabular-nums', 'text-rose-700' => $pendientes > 0, 'text-stone-900' => $pendientes === 0])>{{ $pendientes }}</p>
                <p class="mt-1 text-xs text-stone-500 group-hover:text-stone-700">{{ $pendientes > 0 ? 'Revisar ahora →' : 'Todo al día' }}</p>
            </a>
            @foreach ([
                ['Profesores', $totales['profesores'], $totales['profesoresInactivos'], 'usuarios', route('admin.profesores.index')],
                ['Materias', $totales['materias'], $totales['materiasInactivas'], 'libro', route('admin.materias.index')],
            ] as [$etiqueta, $total, $inactivos, $icono, $url])
                <a href="{{ $url }}" class="tarjeta group p-5 transition">
                    <p class="flex items-center justify-between text-sm font-medium text-stone-600">{{ $etiqueta }} <x-icono :nombre="$icono" class="size-5 text-stone-400" /></p>
                    <p class="mt-2 font-serif text-3xl font-semibold text-stone-900 tabular-nums">{{ $total }}</p>
                    <p class="mt-1 text-xs text-stone-500">{{ $inactivos > 0 ? $inactivos.' inactivo'.($inactivos === 1 ? '' : 's') : 'Todos activos' }}</p>
                </a>
            @endforeach
            <div class="tarjeta p-5">
                <p class="flex items-center justify-between text-sm font-medium text-stone-600">Usuarios <x-icono nombre="usuario" class="size-5 text-stone-400" /></p>
                <p class="mt-2 font-serif text-3xl font-semibold text-stone-900 tabular-nums">{{ $totales['usuarios'] }}</p>
                <p class="mt-1 text-xs text-stone-500">Cuentas registradas</p>
            </div>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_20rem]">
            <section class="tarjeta overflow-hidden">
                <div class="flex items-center justify-between border-b border-stone-100 px-5 py-4">
                    <h2 class="font-semibold text-stone-900">Reportes más antiguos sin resolver</h2>
                    <a href="{{ route('admin.reportes.index') }}" class="enlace text-sm">Ver todos</a>
                </div>
                @forelse ($ultimosReportes as $reporte)
                    <div class="border-b border-stone-100 last:border-0">@include('admin.fila-reporte')</div>
                @empty
                    <div class="flex flex-col items-center px-6 py-12 text-center">
                        <span class="inline-flex size-12 items-center justify-center rounded-md bg-marca-50 text-marca-700"><x-icono nombre="check" class="size-6" /></span>
                        <p class="mt-3 font-semibold text-stone-900">No hay reportes pendientes</p>
                        <p class="mt-1 text-sm text-stone-500">Cuando un estudiante reporte contenido aparecerá aquí.</p>
                    </div>
                @endforelse
            </section>

            <aside class="space-y-6">
                <section class="tarjeta p-5">
                    <h2 class="font-semibold text-stone-900">Actividad publicada</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        @foreach ([['Reseñas visibles', $totales['resenas'], 'estrella'], ['Comentarios', $totales['comentarios'], 'comentario'], ['Recursos', $totales['recursos'], 'carpeta']] as [$etiqueta, $valor, $icono])
                            <div class="flex items-center justify-between">
                                <dt class="flex items-center gap-2 text-stone-600"><x-icono :nombre="$icono" class="size-4 text-stone-400" /> {{ $etiqueta }}</dt>
                                <dd class="font-semibold text-stone-900 tabular-nums">{{ $valor }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
                <section class="tarjeta p-5">
                    <h2 class="font-semibold text-stone-900">Accesos rápidos</h2>
                    <div class="mt-4 grid gap-2">
                        <a href="{{ route('admin.profesores.create') }}" class="btn-secundario justify-start"><x-icono nombre="mas" class="size-4" /> Registrar profesor</a>
                        <a href="{{ route('admin.materias.create') }}" class="btn-secundario justify-start"><x-icono nombre="mas" class="size-4" /> Registrar materia</a>
                        <a href="{{ route('estado') }}" class="btn-secundario justify-start" target="_blank" rel="noopener"><x-icono nombre="rayo" class="size-4" /> Estado del nodo</a>
                    </div>
                </section>
            </aside>
        </div>
    </div>
@endsection
