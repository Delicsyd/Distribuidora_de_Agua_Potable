@extends('layouts.app')

@section('title', 'Nosotros')

@section('content')
    <section class="page-heading">
        <div class="container py-5">
            <h1 class="display-5 fw-bold text-water-deep mb-3">Sobre nosotros</h1>
            <p class="lead text-secondary mb-0">Distribuimos productos de agua potable para hogares y negocios.</p>
        </div>
    </section>

    <section class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="content-panel">
                    <h2 class="h3 fw-bold text-water-deep">Nuestras presentaciones</h2>
                    <p class="text-secondary mb-4">
                        Nuestro propósito es facilitar el suministro de agua potable con presentaciones para distintos consumos. En el catálogo puedes consultar precios y existencias para elegir la presentación que necesitas.
                    </p>
                    <a class="btn btn-water" href="{{ route('catalog.index') }}">Ver catálogo</a>
                </div>
            </div>
        </div>
    </section>
@endsection
