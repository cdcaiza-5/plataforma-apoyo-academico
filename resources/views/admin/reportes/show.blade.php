@extends('layouts.app')

@section('titulo', 'Reporte #'.$reporte->id)

@php
    $contenido = $reporte->contenido();
    $esResena = (bool) $reporte->resena_id;
    $esMensaje = (bool) $reporte->mensaje_id;
    $resena = $esResena ? $contenido : $contenido?->resena;
    $objetivo = $resena?->objetivo();
    $autor = $contenido?->autor;
    $esAnonimo = $esResena ? $contenido?->anonima : (! $esMensaje && $contenido?->anonimo);
    $nombrePublico = $esMensaje ? $autor?->name : $contenido?->nombreAutorPublico();
    $puedeSancionar = $autor && ! $autor->esAdministrador();
    $sancionElegida = (string) old('sancion');
@endphp

@section('contenido')
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
        <a href="{{ route('admin.reportes.index', ['estado' => $reporte->estado->value]) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-stone-500 hover:text-stone-800">
            <x-icono nombre="flecha-izq" class="size-4" /> Reportes {{ $reporte->estaPendiente() ? 'pendientes' : 'resueltos' }}
        </a>
        <div class="mt-3 flex flex-wrap items-center gap-3">
            <h1 class="titulo-pagina">Reporte #{{ $reporte->id }}</h1>
            <span @class(['insignia', 'bg-rose-50 text-rose-700' => $reporte->estaPendiente(), 'bg-stone-100 text-stone-600' => ! $reporte->estaPendiente()])>
                {{ $reporte->estado->etiqueta() }}
            </span>
        </div>

        <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_22rem]">
            <div class="space-y-6">
                <section class="tarjeta p-6">
                    <h2 class="text-xs font-semibold tracking-wide text-stone-500 uppercase">{{ ucfirst($reporte->tipoContenido()).($esResena ? ' reportada' : ' reportado') }}</h2>

                    @if ($contenido)
                        @if ($objetivo)
                            <p class="mt-3 text-sm text-stone-500">
                                {{ $esResena ? 'Sobre' : 'En una reseña sobre' }}
                                <a href="{{ $objetivo->urlFicha() }}" class="font-semibold text-stone-800 hover:text-marca-800">{{ $objetivo->nombre }}</a>
                                ({{ $objetivo->tipo() === 'profesor' ? 'profesor' : 'materia' }})
                            </p>
                        @endif

                        <div class="mt-4 flex items-start gap-3">
                            <x-avatar :nombre="$nombrePublico" :anonimo="$esAnonimo" tamano="md" />
                            <div class="min-w-0 flex-1">
                                <p class="flex flex-wrap items-center gap-2 text-sm">
                                    <span class="font-semibold text-stone-900">{{ $nombrePublico }}</span>
                                    @if ($esResena)
                                        <x-estrellas :valor="$contenido->calificacion" tamano="sm" />
                                    @endif
                                    <span class="text-xs text-stone-500">· <x-fecha :valor="$contenido->created_at" /></span>
                                </p>
                                @if ($esAnonimo)
                                    <p class="mt-1 flex items-center gap-1 text-sm text-stone-600">
                                        <x-icono nombre="candado" class="size-3" />
                                        Cuenta del autor (solo administración) <strong>{{ $autor?->name }}</strong>
                                    </p>
                                @endif
                                @if ($esMensaje && $contenido->gif)
                                    <img src="{{ route('admin.reportes.gif', $reporte) }}" alt="GIF del mensaje reportado" loading="lazy" class="mt-3 max-h-60 max-w-full rounded object-contain">
                                @endif
                                @if ($esMensaje)
                                    @include('chat.adjuntos', ['mensaje' => $contenido, 'rutaAdjunto' => 'admin.reportes.adjunto', 'contextoAdjunto' => $reporte])
                                @endif
                                @if ($esMensaje && $reporte->oculta_mensaje)
                                    <p class="mt-3 flex items-center gap-2 text-sm text-stone-600">
                                        <x-icono nombre="ojo-tachado" class="size-4" />
                                        Quien lo reportó lo ocultó en su chat. El autor lo sigue viendo.
                                    </p>
                                @endif
                                @if ($contenido->texto !== null)
                                <blockquote class="mt-3 rounded border-l-4 border-rose-200 bg-stone-50 px-4 py-3 text-[15px] leading-relaxed whitespace-pre-line text-stone-800">{{ $contenido->texto }}</blockquote>
                                @endif
                                @if ($esResena && $contenido->archivos->isNotEmpty())
                                    <div class="mt-3">@include('partials.archivos-adjuntos', ['archivos' => $contenido->archivos])</div>
                                @endif
                            </div>
                        </div>

                        @if (! $esMensaje && $contenido->trashed())
                            <p class="mt-5 flex items-center gap-2 rounded bg-stone-100 px-4 py-3 text-sm text-stone-600">
                                <x-icono nombre="ojo-tachado" class="size-4" />
                                {{ ($esResena ? $contenido->retirada_por_moderacion : $contenido->retirado_por_moderacion) ? 'Este contenido ya fue retirado por moderación.' : 'El autor eliminó este contenido.' }}
                            </p>
                        @endif
                    @else
                        <p class="mt-3 text-sm text-stone-500">El contenido ya no existe.</p>
                    @endif
                </section>

                @if ($otros->isNotEmpty())
                    <section class="tarjeta p-6">
                        <h2 class="font-semibold text-stone-900">Otros reportes sobre este contenido ({{ $otros->count() }})</h2>
                        <ul class="mt-4 divide-y divide-stone-100">
                            @foreach ($otros as $otro)
                                <li class="flex items-start justify-between gap-3 py-3 text-sm">
                                    <div>
                                        <p class="font-medium text-stone-800">{{ $otro->motivo->etiqueta() }}</p>
                                        @if ($otro->detalle)<p class="mt-0.5 text-stone-600">«{{ $otro->detalle }}»</p>@endif
                                        <p class="mt-0.5 text-xs text-stone-500">{{ $otro->reportante->name }} · <x-fecha :valor="$otro->created_at" /></p>
                                    </div>
                                    <span @class(['insignia shrink-0', 'bg-rose-50 text-rose-700' => $otro->estaPendiente(), 'bg-stone-100 text-stone-600' => ! $otro->estaPendiente()])>{{ $otro->estado->etiqueta() }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($autor && ! $autor->esAdministrador())
                    <section class="tarjeta p-6">
                        <h2 class="font-semibold text-stone-900">Sanciones de {{ $autor->name }}</h2>
                        @if ($historial->isEmpty())
                            <p class="mt-2 text-sm text-stone-500">Esta cuenta no tiene sanciones anteriores.</p>
                        @else
                            <ul class="mt-4 divide-y divide-stone-100">
                                @foreach ($historial as $sancion)
                                    <li class="flex items-start justify-between gap-3 py-3 text-sm">
                                        <div class="min-w-0">
                                            <p class="font-medium text-stone-800">
                                                {{ $sancion->tipo->etiqueta() }}
                                                <span class="font-normal text-stone-500">· {{ $sancion->vence_en ? 'hasta el '.$sancion->finTexto() : 'hasta que se levante' }}</span>
                                            </p>
                                            <p class="mt-0.5 whitespace-pre-line text-stone-600 wrap-anywhere">«{{ $sancion->motivo }}»</p>
                                            <p class="mt-0.5 text-xs text-stone-500">
                                                {{ $sancion->administrador?->name ?? 'Administración' }} · <x-fecha :valor="$sancion->created_at" />
                                                @if ($sancion->levantada_en)
                                                    · levantada por {{ $sancion->levantador?->name ?? 'administración' }} <x-fecha :valor="$sancion->levantada_en" />
                                                @endif
                                            </p>
                                        </div>
                                        <span @class([
                                            'insignia shrink-0',
                                            'bg-rose-50 text-rose-700' => $sancion->estaVigente() && $sancion->esBloqueo(),
                                            'bg-amber-100 text-amber-900' => $sancion->estaVigente() && ! $sancion->esBloqueo(),
                                            'bg-stone-100 text-stone-600' => ! $sancion->estaVigente(),
                                        ])>{{ $sancion->estado() }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                @endif
            </div>

            <aside class="space-y-6">
                <section class="tarjeta p-6">
                    <h2 class="font-semibold text-stone-900">Detalle del reporte</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div><dt class="text-xs text-stone-500">Motivo</dt><dd class="font-medium text-stone-900">{{ $reporte->motivo->etiqueta() }}</dd></div>
                        @if ($reporte->detalle)
                            <div><dt class="text-xs text-stone-500">Comentario del reportante</dt><dd class="text-stone-700">«{{ $reporte->detalle }}»</dd></div>
                        @endif
                        <div><dt class="text-xs text-stone-500">Reportado por</dt><dd class="text-stone-900">{{ $reporte->reportante->name }}</dd></div>
                        <div><dt class="text-xs text-stone-500">Fecha</dt><dd class="text-stone-900"><x-fecha :valor="$reporte->created_at" /></dd></div>
                    </dl>
                </section>

                @if ($reporte->estaPendiente())
                    <section class="tarjeta border-amber-200 p-6">
                        <h2 class="font-semibold text-stone-900">Decisión</h2>
                        <p class="mt-1 text-sm text-stone-500">
                            La decisión cierra también los demás reportes pendientes sobre este contenido.
                            @if ($esResena) Retirar una reseña recalcula el promedio de la ficha. @endif
                        </p>
                        <form method="POST" action="{{ route('admin.reportes.resolver', $reporte) }}" class="mt-5 space-y-5" data-confirmar="¿Resolver el reporte con esta decisión?">
                            @csrf
                            <fieldset>
                                <legend class="etiqueta">Contenido</legend>
                                @if ($esMensaje)
                                    <input type="hidden" name="decision" value="{{ \App\Enums\DecisionReporte::Conservado->value }}">
                                    <p class="text-sm text-stone-600">Los mensajes privados se conservan. Puedes sancionar al autor.</p>
                                @else
                                    <div class="grid gap-1.5 text-sm text-stone-800">
                                        <label class="flex items-center gap-2">
                                            <input type="radio" name="decision" value="{{ \App\Enums\DecisionReporte::Conservado->value }}" class="accent-marca-700" @checked(old('decision', 'conservado') === 'conservado')>
                                            Conservar
                                        </label>
                                        <label class="flex items-center gap-2">
                                            <input type="radio" name="decision" value="{{ \App\Enums\DecisionReporte::Retirado->value }}" class="accent-marca-700" @checked(old('decision') === 'retirado') @disabled($contenido?->trashed())>
                                            Retirar{{ $contenido?->trashed() ? ' (ya no está publicado)' : '' }}
                                        </label>
                                    </div>
                                @endif
                            </fieldset>

                            @if ($puedeSancionar)
                                {{-- La duración y el motivo solo se muestran cuando hay sanción (CSS :has, sin JavaScript). --}}
                                <fieldset class="group/sancion">
                                    <legend class="etiqueta">Cuenta del autor</legend>
                                    <div class="grid gap-1.5 text-sm text-stone-800">
                                        <label class="flex items-center gap-2">
                                            <input type="radio" name="sancion" value="" class="accent-marca-700" @checked($sancionElegida === '')>
                                            Sin sanción
                                        </label>
                                        <label class="flex items-center gap-2">
                                            <input type="radio" name="sancion" value="{{ \App\Enums\TipoSancion::Advertencia->value }}" class="accent-marca-700" @checked($sancionElegida === 'advertencia')>
                                            Advertencia ({{ \App\Models\Sancion::DIAS_ADVERTENCIA }} días)
                                        </label>
                                        <label class="flex items-center gap-2">
                                            <input type="radio" name="sancion" value="{{ \App\Enums\TipoSancion::Bloqueo->value }}" class="accent-marca-700" @checked($sancionElegida === 'bloqueo')>
                                            Bloqueo
                                        </label>
                                    </div>

                                    <div class="hidden group-has-[[value=bloqueo]:checked]/sancion:block">
                                        <label for="duracion" class="etiqueta mt-4">Duración del bloqueo</label>
                                        <select id="duracion" name="duracion" class="campo">
                                            @foreach (\App\Enums\DuracionBloqueo::cases() as $opcion)
                                                <option value="{{ $opcion->value }}" @selected(old('duracion', \App\Enums\DuracionBloqueo::Semana->value) === $opcion->value)>{{ $opcion->etiqueta() }}</option>
                                            @endforeach
                                        </select>
                                        <x-error campo="duracion" />
                                    </div>

                                    <div class="hidden group-has-[[value=advertencia]:checked]/sancion:block group-has-[[value=bloqueo]:checked]/sancion:block">
                                        <label for="motivo" class="etiqueta mt-4">Motivo para el autor</label>
                                        <textarea id="motivo" name="motivo" rows="3" maxlength="500" class="campo">{{ old('motivo') }}</textarea>
                                        <p class="mt-1 text-xs text-stone-500">El autor lo verá en su cuenta.</p>
                                        <x-error campo="motivo" />
                                    </div>
                                </fieldset>
                            @elseif ($autor)
                                <p class="text-sm text-stone-500">Las cuentas de administración no admiten sanciones.</p>
                            @endif

                            <button class="btn-primario w-full"><x-icono nombre="check" class="size-4" /> Resolver reporte</button>
                        </form>
                    </section>
                @else
                    <section class="tarjeta p-6">
                        <h2 class="font-semibold text-stone-900">Resolución</h2>
                        <dl class="mt-4 space-y-3 text-sm">
                            <div><dt class="text-xs text-stone-500">Decisión</dt><dd class="font-medium text-stone-900">{{ $reporte->decision->etiqueta() }}</dd></div>
                            @if ($sancionDelReporte)
                                <div>
                                    <dt class="text-xs text-stone-500">Sanción al autor</dt>
                                    <dd class="text-stone-900">
                                        {{ $sancionDelReporte->tipo->etiqueta() }} {{ $sancionDelReporte->vence_en ? 'hasta el '.$sancionDelReporte->finTexto() : 'hasta que se levante' }}
                                        <span class="text-stone-500">({{ mb_strtolower($sancionDelReporte->estado()) }})</span>
                                    </dd>
                                </div>
                            @endif
                            <div><dt class="text-xs text-stone-500">Resuelto por</dt><dd class="text-stone-900">{{ $reporte->resolutor?->name ?? '—' }}</dd></div>
                            <div><dt class="text-xs text-stone-500">Fecha</dt><dd class="text-stone-900"><x-fecha :valor="$reporte->resuelto_en" /></dd></div>
                        </dl>
                    </section>
                @endif
            </aside>
        </div>
    </div>
@endsection
