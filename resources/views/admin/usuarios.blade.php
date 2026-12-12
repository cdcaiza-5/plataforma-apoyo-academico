@extends('layouts.app')

@section('titulo', 'Usuarios')

@section('contenido')
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
        @include('admin.nav', ['titulo' => 'Usuarios', 'subtitulo' => 'Estados de moderación de las cuentas de la plataforma.'])

        <div class="tarjeta mt-6 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50">
                    <tr>
                        <th scope="col" class="px-4 py-3">Usuario</th>
                        <th scope="col" class="px-4 py-3">Rol</th>
                        <th scope="col" class="px-4 py-3">Estado</th>
                        <th scope="col" class="px-4 py-3">Advertencia</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($usuarios as $cuenta)
                        <tr>
                            <th scope="row" class="px-4 py-3 wrap-anywhere">{{ $cuenta->name }}</th>
                            <td class="px-4 py-3">{{ $cuenta->rol->etiqueta() }}</td>
                            <td class="px-4 py-3">
                                @if ($cuenta->bloqueado_en)
                                    <span class="insignia bg-rose-50 text-rose-700">Bloqueado</span>
                                    <p class="mt-1"><x-fecha :valor="$cuenta->bloqueado_en" /></p>
                                @elseif ($cuenta->advertido_en)
                                    <span class="insignia bg-amber-100 text-amber-900">Advertido</span>
                                @else
                                    <span class="insignia bg-stone-100 text-stone-600">Sin novedad</span>
                                @endif
                            </td>
                            <td class="max-w-xs px-4 py-3 wrap-anywhere">
                                @if ($cuenta->advertido_en)
                                    <p>{{ $cuenta->advertencia_moderacion }}</p>
                                    <p class="mt-1 text-stone-500"><x-fecha :valor="$cuenta->advertido_en" /></p>
                                @else
                                    <span class="text-stone-500">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $usuarios->links('partials.paginacion') }}
    </div>
@endsection
