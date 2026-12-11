<section class="mt-6 grid gap-4 sm:grid-cols-2" aria-label="Ubicación en la malla">
    <div class="tarjeta p-4">
        <h2 class="font-serif text-xl font-semibold">Debe aprobar antes</h2>
        @if ($materia->prerrequisitos->isEmpty())
            <p class="mt-2 text-sm text-stone-600">Sin asignaturas previas registradas.</p>
        @else
            <ul class="mt-2 space-y-2">
                @foreach ($materia->prerrequisitos as $requisito)
                    <li><a class="enlace" href="{{ $requisito->urlFicha() }}">{{ $requisito->nombre }}</a></li>
                @endforeach
            </ul>
        @endif
    </div>
    <div class="tarjeta p-4">
        <h2 class="font-serif text-xl font-semibold">Materias que habilita</h2>
        @forelse ($materia->habilita as $siguiente)
            @php $otros = $siguiente->prerrequisitos->reject(fn ($requisito) => $requisito->is($materia)); @endphp
            <div class="mt-2">
                <a class="enlace" href="{{ $siguiente->urlFicha() }}">{{ $siguiente->nombre }}</a>
                @if ($otros->isNotEmpty())
                    <p class="text-sm text-stone-600">También requiere
                        @foreach ($otros as $otro)
                            <a class="enlace" href="{{ $otro->urlFicha() }}">{{ $otro->nombre }}</a>@unless ($loop->last), @endunless
                        @endforeach
                    </p>
                @endif
            </div>
        @empty
            <p class="mt-2 text-sm text-stone-600">Sin materias posteriores registradas.</p>
        @endforelse
    </div>
</section>
