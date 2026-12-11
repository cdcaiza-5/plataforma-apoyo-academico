@extends('layouts.app')

@section('titulo', 'Malla de Software')

@section('contenido')
    <section class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        <h1 class="titulo-pagina">Malla de Ingeniería de Software</h1>
        <p class="mt-2 text-stone-600">Universidad de las Fuerzas Armadas ESPE · Sede Matriz y Latacunga</p>
        <nav class="my-5 flex flex-wrap gap-2" aria-label="Malla de Software">
            <a href="{{ asset('documentos/malla-software-espe.pdf') }}" class="btn-primario" target="_blank" rel="noopener">Abrir PDF original</a>
            <a href="{{ route('materias.semestres') }}" class="btn-secundario">Explorar por semestre</a>
        </nav>
        <iframe src="{{ asset('documentos/malla-software-espe.pdf') }}" title="PDF de la malla curricular de Software" class="h-[75vh] min-h-96 w-full rounded border border-stone-200 bg-white" loading="lazy"></iframe>
    </section>
@endsection
