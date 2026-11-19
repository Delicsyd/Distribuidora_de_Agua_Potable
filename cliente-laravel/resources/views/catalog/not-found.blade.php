@extends('layouts.app')

@section('title', 'Producto no encontrado')

@section('content')
    <section class="container py-5">
        <div class="empty-state text-center">
            <h1 class="h2 fw-bold text-water-deep">Producto no encontrado</h1>
            <p class="text-secondary">Este producto ya no está disponible en el catálogo.</p>
            <a class="btn btn-water" href="{{ route('catalog.index') }}">Volver al catálogo</a>
        </div>
    </section>
@endsection
