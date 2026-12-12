@extends('layouts.app')

@section('titulo', 'Normas de la comunidad')

@php
    // Cada norma nombra el motivo con el que se reporta su incumplimiento (MotivoReporte).
    $normas = [
        ['Opina sobre la experiencia académica', 'Habla de cómo se enseña y se evalúa: claridad, organización, carga de trabajo, retroalimentación. No de la apariencia, la vida privada ni las creencias de nadie.', null],
        ['Respeta a todas las personas', 'Sin insultos, burlas, amenazas ni discriminación, tampoco hacia otros estudiantes. Una crítica dura también puede ser respetuosa.', \App\Enums\MotivoReporte::Ofensivo],
        ['Cuenta lo que viviste', 'No inventes situaciones ni presentes rumores como hechos. Si es tu opinión, que se note.', \App\Enums\MotivoReporte::Falso],
        ['Protege los datos personales', 'No publiques teléfonos, direcciones, correos, fotos ni capturas de conversaciones de otra persona sin su permiso.', \App\Enums\MotivoReporte::DatosPersonales],
        ['Sin spam ni publicidad', 'No promociones ventas, servicios ni enlaces ajenos al estudio, y no repitas la misma publicación.', \App\Enums\MotivoReporte::Spam],
        ['Comparte material que sirva para estudiar', 'Apuntes, resúmenes y guías. No subas evaluaciones que todavía no se han rendido ni archivos que no tienes derecho a compartir.', \App\Enums\MotivoReporte::Otro],
    ];

    $plazos = collect(\App\Enums\DuracionBloqueo::cases())
        ->reject(fn ($duracion) => $duracion === \App\Enums\DuracionBloqueo::Indefinida)
        ->map(fn ($duracion) => $duracion->etiqueta())
        ->join(', ', ' o ');
@endphp

@section('contenido')
    <article class="mx-auto max-w-3xl px-4 py-8 sm:px-6">
        <h1 class="titulo-pagina">Normas de la comunidad</h1>
        <p class="mt-2 max-w-prose text-stone-600">
            Apoyo Académico existe para que los estudiantes compartan experiencias útiles sobre profesores y materias.
            Estas normas valen para reseñas, comentarios, recursos y mensajes privados.
        </p>

        <section class="mt-10" aria-labelledby="normas-publicar">
            <h2 id="normas-publicar" class="titulo-seccion">Al publicar</h2>
            <ol class="mt-4 border-t border-stone-200">
                @foreach ($normas as [$titulo, $texto, $motivo])
                    <li class="grid grid-cols-[2rem_minmax(0,1fr)] gap-x-3 border-b border-stone-200 py-4">
                        <span class="font-serif text-lg font-semibold text-marca-700">{{ $loop->iteration }}</span>
                        <div>
                            <p class="font-semibold text-stone-900">{{ $titulo }}</p>
                            <p class="mt-1 text-[15px] leading-relaxed text-stone-700">{{ $texto }}</p>
                            @if ($motivo)
                                <p class="mt-2 text-xs text-stone-500">Se reporta como «{{ $motivo->etiqueta() }}».</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="mt-10" aria-labelledby="normas-anonimato">
            <h2 id="normas-anonimato" class="titulo-seccion">Anonimato</h2>
            <p class="mt-3 max-w-prose text-[15px] leading-relaxed text-stone-700">
                Una reseña o un comentario anónimo oculta tu nombre ante los demás estudiantes. Administración sí puede ver
                qué cuenta lo publicó cuando alguien lo reporta. El anonimato protege tu opinión, no un abuso.
            </p>
        </section>

        <section class="mt-10" aria-labelledby="normas-moderacion">
            <h2 id="normas-moderacion" class="titulo-seccion">Cómo se modera</h2>
            <ol class="mt-4 grid gap-x-6 border-t border-stone-200 sm:grid-cols-3">
                <li class="border-b border-stone-200 py-4 sm:border-b-0">
                    <p class="font-semibold text-stone-900">Reporte</p>
                    <p class="mt-1 text-sm text-stone-600">Cualquier estudiante puede reportar una reseña, un comentario o un mensaje que recibió, con un motivo.</p>
                </li>
                <li class="border-b border-stone-200 py-4 sm:border-b-0">
                    <p class="font-semibold text-stone-900">Revisión</p>
                    <p class="mt-1 text-sm text-stone-600">Administración revisa el contenido y el historial de la cuenta que lo publicó.</p>
                </li>
                <li class="py-4">
                    <p class="font-semibold text-stone-900">Decisión</p>
                    <p class="mt-1 text-sm text-stone-600">Conserva o retira la publicación y, si corresponde, sanciona a la cuenta. Los mensajes privados no se retiran.</p>
                </li>
            </ol>

            <dl class="mt-4 border-t border-stone-200">
                <div class="grid gap-x-6 gap-y-1 border-b border-stone-200 py-4 sm:grid-cols-[9rem_minmax(0,1fr)]">
                    <dt class="font-semibold text-amber-900">Advertencia</dt>
                    <dd class="text-[15px] leading-relaxed text-stone-700">Un aviso visible en tu cuenta durante {{ \App\Models\Sancion::DIAS_ADVERTENCIA }} días. No limita lo que puedes hacer.</dd>
                </div>
                <div class="grid gap-x-6 gap-y-1 border-b border-stone-200 py-4 sm:grid-cols-[9rem_minmax(0,1fr)]">
                    <dt class="font-semibold text-rose-800">Bloqueo</dt>
                    <dd class="text-[15px] leading-relaxed text-stone-700">
                        De {{ $plazos }}, o hasta que administración lo levante. Puedes iniciar sesión y consultar, pero no publicar,
                        comentar, reaccionar, reportar ni usar los mensajes.
                    </dd>
                </div>
            </dl>
            <p class="mt-4 max-w-prose text-[15px] leading-relaxed text-stone-700">
                No hace falta una advertencia previa: un caso grave, como una amenaza o la exposición de datos personales,
                puede llevar directamente a un bloqueo. Toda sanción indica el motivo y la fecha de fin, que verás al entrar.
            </p>
        </section>

        <section class="mt-10" aria-labelledby="normas-mensajes">
            <h2 id="normas-mensajes" class="titulo-seccion">En tus mensajes</h2>
            <p class="mt-3 max-w-prose text-[15px] leading-relaxed text-stone-700">
                Si recibes un mensaje que incumple estas normas, repórtalo desde la conversación. En el mismo paso puedes
                ocultarlo en tu chat y bloquear al contacto. Administración puede revisar el mensaje reportado y sus adjuntos.
                El bloqueo personal se deshace desde la conversación cuando quieras.
            </p>
        </section>

        <p class="mt-10 border-t border-stone-200 pt-4 text-sm text-stone-600">
            ¿Dudas sobre estas normas? Escribe a administración desde
            @auth<a href="{{ route('chat.index') }}" class="enlace">Mensajes</a>@else<span>Mensajes</span>@endauth;
            su cuenta aparece en el buscador de personas.
        </p>
    </article>
@endsection
