@props(['tituloPanel', 'textoPanel'])

{{-- Marco de dos columnas para registro e inicio de sesión. --}}
<div class="mx-auto grid max-w-5xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-2 lg:py-16">
    <aside class="relative hidden overflow-hidden rounded-3xl bg-marca-950 p-10 text-white lg:flex lg:flex-col">
        <div class="pointer-events-none absolute inset-0 opacity-50"
            style="background-image: radial-gradient(circle at 20% 10%, rgb(70 187 128 / .5), transparent 45%), radial-gradient(circle at 90% 90%, rgb(251 191 36 / .25), transparent 40%);"></div>
        <div class="relative">
            <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-white/10 backdrop-blur"><x-icono nombre="birrete" class="size-6" /></span>
            <h2 class="mt-8 text-3xl font-bold tracking-tight">{{ $tituloPanel }}</h2>
            <p class="mt-3 text-marca-100/90">{{ $textoPanel }}</p>
        </div>
        <ul class="relative mt-auto space-y-3 pt-10 text-sm text-marca-50">
            <li class="flex items-center gap-3"><span class="inline-flex size-8 items-center justify-center rounded-xl bg-white/10"><x-icono nombre="estrella" class="size-4" /></span> Califica profesores y materias de 1 a 5 estrellas</li>
            <li class="flex items-center gap-3"><span class="inline-flex size-8 items-center justify-center rounded-xl bg-white/10"><x-icono nombre="ojo-tachado" class="size-4" /></span> Publica de forma anónima si lo prefieres</li>
            <li class="flex items-center gap-3"><span class="inline-flex size-8 items-center justify-center rounded-xl bg-white/10"><x-icono nombre="carpeta" class="size-4" /></span> Comparte apuntes y guías en PDF o imagen</li>
            <li class="flex items-center gap-3"><span class="inline-flex size-8 items-center justify-center rounded-xl bg-white/10"><x-icono nombre="candado" class="size-4" /></span> Tu correo nunca se muestra públicamente</li>
        </ul>
    </aside>

    <div class="tarjeta p-6 sm:p-10">
        {{ $slot }}
    </div>
</div>
