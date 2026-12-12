@extends('layouts.app')

@section('titulo', 'Mi historial')

@section('contenido')
    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6">
        @include('perfil.nav', ['titulo' => 'Mi historial', 'subtitulo' => 'Tus reseñas, comentarios y recursos, del más reciente al más antiguo. Solo tú lo ves.'])

        <div class="mt-6 flex flex-wrap gap-2">
            @foreach (['todo' => 'Todo', 'resenas' => 'Reseñas', 'comentarios' => 'Comentarios', 'recursos' => 'Recursos'] as $clave => $etiqueta)
                <a href="{{ route('perfil.historial', $clave === 'todo' ? [] : ['tipo' => $clave]) }}" @class([
                    'rounded border px-3.5 py-1.5 text-sm font-medium transition',
                    'border-marca-600 bg-marca-700 text-white' => $filtro === $clave,
                    'border-stone-300 bg-white text-stone-600 hover:border-stone-400' => $filtro !== $clave,
                ])>{{ $etiqueta }}</a>
            @endforeach
        </div>

        @if ($elementos->isEmpty())
            <x-vacio icono="reloj" titulo="Todavía no hay publicaciones aquí" class="mt-6">
                Cuando publiques reseñas, comentarios o recursos aparecerán en este historial.
            </x-vacio>
        @else
            <ol class="mt-6 space-y-3">
                @foreach ($elementos as $elemento)
                    @php
                        $modelo = $elemento['modelo'];
                        $retirado = method_exists($modelo, 'trashed') && $modelo->trashed();
                    @endphp
                    <li class="tarjeta flex gap-4 p-5">
                        @php
                            [$icono, $color, $etiquetaTipo] = match ($elemento['tipo']) {
                                'resena' => ['estrella', 'border border-stone-200 bg-stone-50 text-stone-500', 'Reseña'],
                                'comentario' => ['comentario', 'border border-stone-200 bg-stone-50 text-stone-500', 'Comentario'],
                                'recurso' => ['carpeta', 'border border-stone-200 bg-stone-50 text-stone-500', 'Recurso'],
                            };
                        @endphp
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded {{ $color }}">
                            <x-icono :nombre="$icono" class="size-5" />
                        </span>

                        <div class="min-w-0 flex-1">
                            <p class="flex flex-wrap items-center gap-2 text-xs text-stone-500">
                                <span class="font-semibold text-stone-700">{{ $etiquetaTipo }}</span>
                                · <x-fecha :valor="$elemento['fecha']" />
                                @if ($elemento['tipo'] === 'resena' && $modelo->anonima)
                                    <span class="insignia bg-stone-100 text-stone-600">Anónima</span>
                                @endif
                                @if ($retirado)
                                    <span class="insignia bg-rose-50 text-rose-700">Retirada por moderación</span>
                                @endif
                            </p>

                            @if ($elemento['tipo'] === 'resena')
                                @php $objetivo = $modelo->objetivo(); @endphp
                                <p class="mt-1 text-sm font-semibold text-stone-900">
                                    {{ $objetivo?->nombre }} <x-estrellas :valor="$modelo->calificacion" tamano="sm" class="ml-1" />
                                </p>
                                <p class="mt-1 line-clamp-2 text-sm text-stone-600">{{ $modelo->texto ?? 'Solo puntuación' }}</p>
                                @unless ($retirado)
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        <a href="{{ $objetivo->urlFicha() }}#resena-{{ $modelo->id }}" class="btn-secundario btn-chico"><x-icono nombre="ojo" class="size-3.5" /> Ver</a>
                                        <a href="{{ route('resenas.edit', $modelo) }}" class="btn-secundario btn-chico"><x-icono nombre="lapiz" class="size-3.5" /> Editar</a>
                                        <form method="POST" action="{{ route('resenas.destroy', $modelo) }}" data-confirmar="¿Eliminar tu reseña?">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn-secundario btn-chico text-rose-700"><x-icono nombre="papelera" class="size-3.5" /> Eliminar</button>
                                        </form>
                                    </div>
                                @endunless
                            @elseif ($elemento['tipo'] === 'comentario')
                                @php $objetivo = $modelo->resena?->objetivo(); @endphp
                                <p class="mt-1 text-sm text-stone-500">En una reseña sobre <span class="font-semibold text-stone-800">{{ $objetivo?->nombre }}</span></p>
                                <p class="mt-1 line-clamp-2 text-sm text-stone-700">«{{ $modelo->texto }}»</p>
                                @if (! $retirado && $modelo->resena && ! $modelo->resena->trashed())
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        <a href="{{ $objetivo->urlFicha() }}#comentario-{{ $modelo->id }}" class="btn-secundario btn-chico"><x-icono nombre="ojo" class="size-3.5" /> Ver</a>
                                        <form method="POST" action="{{ route('comentarios.destroy', $modelo) }}" data-confirmar="¿Eliminar tu comentario?">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn-secundario btn-chico text-rose-700"><x-icono nombre="papelera" class="size-3.5" /> Eliminar</button>
                                        </form>
                                    </div>
                                @endif
                            @else
                                <p class="mt-1 text-sm font-semibold text-stone-900">{{ $modelo->titulo }}</p>
                                <p class="mt-0.5 text-sm text-stone-500">{{ $modelo->materia->nombre }} · {{ $modelo->archivos_count }} {{ $modelo->archivos_count === 1 ? 'archivo' : 'archivos' }}</p>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <a href="{{ route('recursos.show', $modelo) }}" class="btn-secundario btn-chico"><x-icono nombre="ojo" class="size-3.5" /> Ver</a>
                                </div>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
            {{ $elementos->links('partials.paginacion') }}
        @endif
    </div>
@endsection
