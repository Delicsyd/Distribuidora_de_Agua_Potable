@extends('layouts.app')

@section('title', 'Catálogo no disponible')

@section('content')
    <section class="container py-5">
        <div class="empty-state text-center">
            <h1 class="h2 fw-bold text-water-deep">No pudimos cargar el catálogo</h1>
            <p class="text-secondary">{{ $message }}</p>
            <a class="btn btn-water" href="{{ route('catalog.index') }}">Intentar de nuevo</a>
        </div>
    </section>
@endsection
