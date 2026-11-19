@extends('layouts.app')

@section('title', 'Contacto')

@section('content')
    <section class="page-heading">
        <div class="container py-5">
            <h1 class="display-5 fw-bold text-water-deep mb-3">Contacto</h1>
            <p class="lead text-secondary mb-0">Atención para consultas de productos y disponibilidad.</p>
        </div>
    </section>

    <section class="container py-5">
        <div class="contact-panel mx-auto text-center">
            <h2 class="h4 fw-bold text-water-deep">Correo de atención</h2>
            @php($email = config('services.contact.email'))
            @if ($email)
                <a class="btn btn-water mt-2" href="mailto:{{ $email }}">{{ $email }}</a>
            @else
                <p class="text-secondary mb-4">El correo de atención está pendiente de publicación.</p>
                <a class="btn btn-water" href="{{ route('catalog.index') }}">Consultar productos</a>
            @endif
        </div>
    </section>
@endsection
