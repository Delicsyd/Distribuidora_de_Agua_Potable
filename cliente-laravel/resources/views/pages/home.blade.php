@extends('layouts.app')

@section('title', 'Inicio')

@section('content')
    <section class="home-hero">
        <div class="container py-5 py-lg-6">
            <div class="row align-items-center g-5">
                <div class="col-lg-7">
                    <h1 class="display-4 fw-bold text-water-deep mb-3">Agua para acompañar cada día</h1>
                    <p class="lead text-secondary mb-4">
                        Distribuimos agua potable para hogares y negocios. Consulta las presentaciones disponibles en el catálogo.
                    </p>
                    <div class="d-flex flex-wrap gap-3">
                        <a class="btn btn-water btn-lg" href="{{ route('catalog.index') }}">Explorar catálogo</a>
                        <a class="btn btn-outline-water btn-lg" href="{{ route('about') }}">Conócenos</a>
                    </div>
                </div>
                <div class="col-lg-5" aria-hidden="true">
                    <div class="home-illustration">
                        <div class="water-drop-art"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="container py-5">
        <div class="d-flex align-items-md-center justify-content-between flex-column flex-md-row gap-3">
            <div>
                <h2 class="h4 fw-bold text-water-deep">Atención a clientes</h2>
                <p class="text-secondary mb-0">Consulta la información de atención de la distribuidora.</p>
            </div>
            <a class="btn btn-outline-water flex-shrink-0 align-self-start align-self-md-center" href="{{ route('contact') }}">Contacto</a>
        </div>
    </section>
@endsection
