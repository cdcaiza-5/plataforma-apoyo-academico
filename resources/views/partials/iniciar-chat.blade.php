<form method="POST" action="{{ route('chat.publicacion', [$tipo, $id]) }}">
    @csrf
    <button type="submit" class="btn-secundario btn-chico">
        <x-icono nombre="comentario" class="size-4" /> Chatear
    </button>
</form>
