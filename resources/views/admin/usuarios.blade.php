@extends('layouts.app')

@section('titulo', 'Usuarios')

@section('contenido')
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
        @include('admin.nav', ['titulo' => 'Usuarios', 'subtitulo' => 'Sanciones vigentes de las cuentas. Las advertencias y los bloqueos con fecha vencen solos; levántalos aquí solo para corregir un error.'])

        <div class="tarjeta relative mt-6 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50">
                    <tr>
                        <th scope="col" class="px-4 py-3">Usuario</th>
                        <th scope="col" class="px-4 py-3">Rol</th>
                        <th scope="col" class="px-4 py-3">Estado</th>
                        <th scope="col" class="px-4 py-3">Motivo</th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($usuarios as $cuenta)
                        @php
                            $bloqueo = $cuenta->bloqueoVigente();
                            $advertencia = $cuenta->advertenciaVigente();
                        @endphp
                        <tr>
                            <th scope="row" class="px-4 py-3 align-top break-words">{{ $cuenta->name }}</th>
                            <td class="px-4 py-3 align-top">{{ $cuenta->rol->etiqueta() }}</td>
                            <td class="px-4 py-3 align-top whitespace-nowrap">
                                @if (! $bloqueo && ! $advertencia)
                                    <span class="insignia bg-stone-100 text-stone-600">Sin novedad</span>
                                @endif
                                @if ($bloqueo)
                                    <span class="insignia bg-rose-50 text-rose-700">Bloqueada</span>
                                    <p class="mt-1 text-xs text-stone-500">{{ $bloqueo->vence_en ? 'Hasta el '.$bloqueo->finTexto() : 'Hasta que se levante' }}</p>
                                @endif
                                @if ($advertencia)
                                    <span @class(['insignia bg-amber-100 text-amber-900', 'mt-2' => $bloqueo])>Advertida</span>
                                    <p class="mt-1 text-xs text-stone-500">Hasta el {{ $advertencia->finTexto() }}</p>
                                @endif
                            </td>
                            <td class="max-w-xs px-4 py-3 align-top wrap-anywhere">
                                @foreach (array_filter([$bloqueo, $advertencia]) as $sancion)
                                    <p @class(['mt-2' => ! $loop->first])>{{ $sancion->motivo }}</p>
                                @endforeach
                                @if (! $bloqueo && ! $advertencia)
                                    <span class="text-stone-500">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 align-top">
                                <div class="flex flex-col items-end gap-2">
                                    @if ($bloqueo)
                                        <form method="POST" action="{{ route('admin.usuarios.desbloquear', $cuenta) }}" data-confirmar="¿Desbloquear la cuenta de {{ $cuenta->name }}? La advertencia, si tiene, sigue vigente.">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn-secundario btn-chico">Desbloquear</button>
                                        </form>
                                    @endif
                                    @if ($advertencia)
                                        <form method="POST" action="{{ route('admin.usuarios.advertencia.quitar', $cuenta) }}" data-confirmar="¿Quitar la advertencia de {{ $cuenta->name }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn-secundario btn-chico">Quitar advertencia</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $usuarios->links('partials.paginacion') }}
    </div>
@endsection
