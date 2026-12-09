@extends('layouts.app')

@section('titulo', 'Reportes · Administración')

@section('contenido')
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
        @include('admin.nav', ['titulo' => 'Reportes', 'subtitulo' => 'Revisa el contenido reportado y decide si se conserva o se retira.'])

        <div class="mt-6 flex flex-wrap gap-2">
            @foreach (\App\Enums\EstadoReporte::cases() as $opcion)
                <a href="{{ route('admin.reportes.index', ['estado' => $opcion->value]) }}" @class([
                    'inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-sm font-medium transition',
                    'border-marca-600 bg-marca-700 text-white' => $estado === $opcion,
                    'border-stone-300 bg-white text-stone-600 hover:border-stone-400' => $estado !== $opcion,
                ])>
                    {{ $opcion === \App\Enums\EstadoReporte::Pendiente ? 'Pendientes' : 'Resueltos' }}
                    <span @class([
                        'rounded-full px-1.5 text-xs tabular-nums',
                        'bg-white/20' => $estado === $opcion,
                        'bg-stone-100' => $estado !== $opcion,
                    ])>{{ $conteo[$opcion->value] ?? 0 }}</span>
                </a>
            @endforeach
        </div>

        @if ($reportes->isEmpty())
            <x-vacio :icono="$estado === \App\Enums\EstadoReporte::Pendiente ? 'check' : 'bandera'"
                :titulo="$estado === \App\Enums\EstadoReporte::Pendiente ? 'No hay reportes pendientes' : 'Aún no se ha resuelto ningún reporte'" class="mt-6">
                @if ($estado === \App\Enums\EstadoReporte::Pendiente) La comunidad está en orden. @endif
            </x-vacio>
        @else
            @if ($estado === \App\Enums\EstadoReporte::Pendiente)
                <p class="mt-4 text-sm text-stone-500">Ordenados del más antiguo al más reciente.</p>
            @endif
            <div class="tarjeta mt-3 divide-y divide-stone-100 overflow-hidden">
                @foreach ($reportes as $reporte)
                    @include('admin.fila-reporte')
                @endforeach
            </div>
            {{ $reportes->links('partials.paginacion') }}
        @endif
    </div>
@endsection
