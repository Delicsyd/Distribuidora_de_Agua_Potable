@extends('layouts.app')

@section('title', 'Panel administrativo')

@section('content')
    <div class="container py-5">
        <h1 class="mb-4">Panel administrativo</h1>
        @include('admin.flash')

        @if ($apiUnavailable ?? false)
            <div class="alert alert-danger" role="alert">La API administrativa no está disponible. Intenta nuevamente en unos minutos.</div>
        @else
            @if (session('api_admin_name'))
                <p class="lead">Hola, {{ session('api_admin_name') }}.</p>
            @endif

            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-3">
                @foreach (['administradores' => 'Administradores', 'productos' => 'Productos', 'proveedores' => 'Proveedores', 'clientes' => 'Clientes', 'pedidos' => 'Pedidos'] as $module => $title)
                    <div class="col">
                        <a class="card card-body h-100 shadow-sm text-decoration-none fw-semibold" href="{{ route('admin.'.$module.'.index') }}">{{ $title }}</a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
