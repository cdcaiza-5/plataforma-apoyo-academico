@if ($mensaje->adjuntos->isNotEmpty())
    <ul class="mt-2 space-y-2" aria-label="Archivos adjuntos">
        @foreach ($mensaje->adjuntos as $adjunto)
            @php $urlAdjunto = route($rutaAdjunto, [$contextoAdjunto, $adjunto]); @endphp
            <li>
                @if ($adjunto->esImagen())
                    <a href="{{ $urlAdjunto }}" class="block w-fit">
                        <img src="{{ $urlAdjunto }}" alt="{{ $adjunto->nombre_original }}" loading="lazy"
                            class="max-h-60 max-w-full rounded object-contain">
                    </a>
                @else
                    <a href="{{ $urlAdjunto }}" class="btn-secundario btn-chico max-w-full">
                        <x-icono nombre="descargar" class="size-4 shrink-0" />
                        <span class="wrap-anywhere">{{ $adjunto->nombre_original }}</span>
                    </a>
                @endif
            </li>
        @endforeach
    </ul>
@endif
