@props(['campo'])

@error($campo)
    <p class="error"><x-icono nombre="alerta" class="mt-px size-3.5" />{{ $message }}</p>
@enderror
