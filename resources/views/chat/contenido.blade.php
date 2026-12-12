{{-- Texto, GIF y adjuntos de un mensaje. Requiere: $mensaje, $chat --}}
@if ($mensaje->texto !== null)
    <p class="mt-1 whitespace-pre-wrap wrap-anywhere text-stone-900">{{ $mensaje->texto }}</p>
@endif
@if ($mensaje->gif)
    <details class="mt-2">
        <summary class="btn-secundario btn-chico">Ver GIF animado</summary>
        <img src="{{ route('chat.gif', [$chat, $mensaje]) }}" alt="GIF compartido" loading="lazy" class="mt-2 max-h-60 max-w-full rounded object-contain">
    </details>
@endif
@include('chat.adjuntos', ['rutaAdjunto' => 'chat.adjunto', 'contextoAdjunto' => $chat])
