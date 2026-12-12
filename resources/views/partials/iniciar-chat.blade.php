<form method="POST" action="{{ route('chat.publicacion', [$tipo, $id]) }}">
    @csrf
    <button type="submit" class="btn-fantasma btn-chico" title="Escribir un mensaje privado al autor">
        <x-icono nombre="comentario" class="size-4" /> Mensaje
    </button>
</form>
