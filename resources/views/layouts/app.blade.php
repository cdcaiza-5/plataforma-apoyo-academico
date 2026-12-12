<!DOCTYPE html>
<html lang="es" class="h-full scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@hasSection('titulo')@yield('titulo') · @endif{{ config('app.name') }}</title>
        <meta name="description" content="Reseñas de profesores y materias, y recursos de estudio compartidos por estudiantes.">
        <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23126742'/%3E%3Cpath d='M26 13 16 8 6 13l10 5 10-5z' fill='none' stroke='white' stroke-width='2' stroke-linejoin='round'/%3E%3Cpath d='M10 15v5c3 3 9 3 12 0v-5' fill='none' stroke='white' stroke-width='2' stroke-linecap='round'/%3E%3C/svg%3E">

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('head')
    </head>
    <body @activo data-presencia="{{ route('presencia.actualizar') }}" @endactivo class="flex min-h-full flex-col bg-stone-50 font-sans text-stone-800 antialiased">
        <a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded focus:bg-white focus:px-4 focus:py-2 focus:outline-2 focus:outline-marca-600">
            Saltar al contenido
        </a>

        @include('partials.encabezado')

        {{-- Avisos creados por JavaScript (reacciones, favoritos) --}}
        <div id="avisos" class="pointer-events-none fixed top-20 right-4 left-4 z-40 flex flex-col items-end gap-2 sm:left-auto sm:w-96" aria-live="polite"></div>

        <main id="contenido" class="flex-1">
            @include('partials.flash')
            @if ($cuentaModerada = auth()->user())
                @php
                    $bloqueo = $cuentaModerada->bloqueoVigente();
                    $aviso = $bloqueo ?? $cuentaModerada->advertenciaVigente();
                @endphp
                @if ($aviso)
                    <aside class="mx-auto mt-4 max-w-5xl px-4 sm:px-6" aria-label="Moderación de tu cuenta">
                        <div @class([
                            'rounded border px-4 py-3 text-sm',
                            'border-rose-200 bg-rose-50 text-rose-950' => $bloqueo,
                            'border-amber-200 bg-amber-50 text-amber-950' => ! $bloqueo,
                        ])>
                            <p class="font-semibold">
                                @if (! $bloqueo)
                                    Advertencia de moderación
                                @elseif ($bloqueo->vence_en)
                                    Tu cuenta está bloqueada hasta el {{ $bloqueo->finTexto() }}
                                @else
                                    Tu cuenta está bloqueada hasta que administración levante el bloqueo
                                @endif
                            </p>
                            <p class="mt-1 whitespace-pre-wrap wrap-anywhere">{{ $aviso->motivo }}</p>
                            <p class="mt-2 text-xs">
                                @if ($bloqueo)
                                    Mientras dure el bloqueo puedes consultar la plataforma, pero no publicar, comentar, reaccionar, reportar ni usar los mensajes.
                                @else
                                    Este aviso se muestra hasta el {{ $aviso->finTexto() }}. Si vuelve a ocurrir, tu cuenta puede ser bloqueada.
                                @endif
                                <a href="{{ route('normas') }}" class="font-medium underline underline-offset-2">Normas de la comunidad</a>
                            </p>
                        </div>
                    </aside>
                @endif
            @endif
            @yield('contenido')
        </main>

        @include('partials.pie')

        @stack('scripts')
    </body>
</html>
