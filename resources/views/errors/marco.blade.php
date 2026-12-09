{{-- Marco independiente para páginas de error: no depende de la base de datos ni del usuario autenticado. --}}
<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('codigo') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-full flex-col bg-stone-50 font-sans text-stone-800 antialiased">
    <main class="flex flex-1 items-center justify-center px-4 py-16">
        <div class="w-full max-w-lg text-center">
            <a href="{{ url('/') }}" class="mx-auto inline-flex size-12 items-center justify-center rounded-2xl bg-marca-700 text-white shadow-suave" aria-label="Inicio">
                <x-icono nombre="birrete" class="size-6" />
            </a>
            <p class="mt-8 text-sm font-semibold tracking-widest text-marca-700">ERROR @yield('codigo')</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-stone-900 sm:text-4xl">@yield('titulo')</h1>
            <p class="mx-auto mt-4 max-w-md text-stone-600">@yield('mensaje')</p>
            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                @section('acciones')
                    <a href="{{ url('/') }}" class="btn-primario"><x-icono nombre="flecha-izq" class="size-4" /> Volver al inicio</a>
                @show
            </div>
        </div>
    </main>
</body>
</html>
