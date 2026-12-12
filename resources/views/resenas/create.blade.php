@extends('layouts.app')

@section('titulo', 'Escribir reseña')

@section('contenido')
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <h1 class="titulo-pagina">Escribir una reseña</h1>
        <p class="mt-1 text-stone-500">Cuenta tu experiencia de forma respetuosa y útil para otros estudiantes.</p>

        <form method="POST" action="{{ route('resenas.store') }}" enctype="multipart/form-data" class="tarjeta mt-8 space-y-7 p-6 sm:p-8">
            @csrf

            <div>
                <label for="objetivo" class="etiqueta">¿Qué quieres reseñar?</label>
                <select id="objetivo" name="objetivo" required @class(['campo', 'campo-error' => $errors->has('tipo') || $errors->has('objetivo_id')])>
                    <option value="" disabled @selected(! $preseleccion)>Selecciona un profesor o una materia…</option>
                    <optgroup label="Solo profesor">
                        @foreach ($profesores as $profesor)
                            <option value="profesor-{{ $profesor->id }}" @selected($preseleccion === 'profesor-'.$profesor->id)>
                                {{ $profesor->nombre }}{{ $profesor->departamento ? ' — '.$profesor->departamento : '' }}
                            </option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Materia con o sin profesor">
                        @foreach ($materias as $materia)
                            <option value="materia-{{ $materia->id }}" @selected($preseleccion === 'materia-'.$materia->id)>
                                {{ $materia->nombre }}{{ $materia->codigo ? ' ('.$materia->codigo.')' : '' }}
                            </option>
                        @endforeach
                    </optgroup>
                </select>
                <p class="ayuda">Selecciona un profesor para reseñarlo en general. Si eliges una materia, puedes reseñarla sola o indicar quién la dictó.</p>
                <x-error campo="tipo" />
                <x-error campo="objetivo_id" />
            </div>

            <div data-selector-docente>
                <label for="profesor_id" class="etiqueta">¿Quién dictó la materia?</label>
                <select id="profesor_id" name="profesor_id" class="campo">
                    <option value="">Reseñar solo la materia</option>
                    @foreach ($materias->filter(fn ($materia) => $materia->profesores->isNotEmpty()) as $materia)
                        <optgroup label="{{ $materia->nombre }}" data-objetivo="materia-{{ $materia->id }}">
                            @foreach ($materia->profesores as $profesor)
                                <option value="{{ $profesor->id }}" @selected($preseleccion === 'materia-'.$materia->id && (int) old('profesor_id', request('docente')) === $profesor->id)>{{ $profesor->nombre }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <x-error campo="profesor_id" />
            </div>

            @include('partials.selector-estrellas')

            <div>
                <div class="flex items-end justify-between">
                    <label for="texto" class="etiqueta">Tu reseña (opcional)</label>
                    <span id="contador-texto" class="mb-1.5 text-xs text-stone-400 tabular-nums"></span>
                </div>
                <textarea id="texto" name="texto" rows="7" minlength="10" maxlength="3000" data-contador="contador-texto"
                    @class(['campo leading-relaxed', 'campo-error' => $errors->has('texto')])
                    placeholder="¿Cómo explica? ¿Cómo evalúa? ¿Qué recomendarías a quien vaya a cursarla?">{{ old('texto') }}</textarea>
                <x-error campo="texto" />
            </div>

            @include('partials.zona-archivos', ['obligatorio' => false])

            <label class="flex cursor-pointer items-start gap-3 rounded-md border border-stone-200 bg-stone-50/70 p-4 has-checked:border-marca-300 has-checked:bg-marca-50">
                <input type="hidden" name="anonima" value="0">
                <input type="checkbox" name="anonima" value="1" @checked(old('anonima')) class="peer sr-only">
                <span class="relative mt-0.5 inline-flex h-6 w-11 shrink-0 rounded-full bg-stone-300 transition peer-checked:bg-marca-600 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-marca-500
                    after:absolute after:top-0.5 after:left-0.5 after:size-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></span>
                <span>
                    <span class="flex items-center gap-1.5 text-sm font-semibold text-stone-900"><x-icono nombre="ojo-tachado" class="size-4" /> Publicar como anónimo</span>
                    <span class="mt-0.5 block text-xs text-stone-500">
                        Se mostrará «Estudiante anónimo» en lugar de tu nombre. Podrás editarla o eliminarla igual, y los administradores podrán moderarla.
                    </span>
                </span>
            </label>

            <div class="flex flex-col-reverse gap-3 border-t border-stone-100 pt-6 sm:flex-row sm:justify-end">
                <a href="{{ url()->previous() }}" class="btn-secundario">Cancelar</a>
                <button class="btn-primario">Publicar reseña</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const objetivo = document.getElementById('objetivo');
            const docente = document.getElementById('profesor_id');
            const grupos = [...docente.querySelectorAll('optgroup')];
            function actualizar() {
                grupos.forEach(grupo => {
                    grupo.hidden = grupo.disabled = grupo.dataset.objetivo !== objetivo.value;
                });
                if (docente.selectedOptions[0]?.parentElement.disabled) docente.selectedIndex = 0;
                docente.closest('[data-selector-docente]').hidden = !grupos.some(grupo => !grupo.disabled);
            }
            objetivo.addEventListener('change', actualizar);
            actualizar();
        })();
    </script>
@endpush
