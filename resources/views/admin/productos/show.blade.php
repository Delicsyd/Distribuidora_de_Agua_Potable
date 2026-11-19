@extends('layouts.admin')

@section('title', 'Detalle del producto')

@section('content')
<div class="bg-white rounded shadow-sm p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2 mb-0">Detalles del producto</h1>
        <a href="{{ route('admin.productos.index') }}" class="btn btn-outline-secondary">Volver</a>
    </div>

    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <h2 class="h4">{{ $producto['nombre'] ?? 'Sin nombre' }}</h2>
    <div class="col-md-7 col-lg-5 mb-4">
        @include('catalogo.galeria-producto')
    </div>

    <dl class="row">
        <dt class="col-sm-3">ID</dt><dd class="col-sm-9">{{ $producto['id'] ?? '-' }}</dd>
        <dt class="col-sm-3">Descripción</dt><dd class="col-sm-9">{{ $producto['descripcion'] ?? '-' }}</dd>
        <dt class="col-sm-3">Categoría</dt><dd class="col-sm-9">{{ $producto['categoria_id'] ?? '-' }}</dd>
        <dt class="col-sm-3">Presentación</dt><dd class="col-sm-9">{{ $producto['presentacion_id'] ?? '-' }}</dd>
        <dt class="col-sm-3">Marca</dt><dd class="col-sm-9">{{ $producto['marca_id'] ?? '-' }}</dd>
        <dt class="col-sm-3">Precio</dt><dd class="col-sm-9">${{ number_format((float) ($producto['precio'] ?? 0), 2) }}</dd>
        <dt class="col-sm-3">Existencia</dt><dd class="col-sm-9">{{ $producto['existencia'] ?? 0 }}</dd>
        <dt class="col-sm-3">Descuento</dt><dd class="col-sm-9">{{ $producto['descuento'] ?? 0 }}</dd>
        <dt class="col-sm-3">Estado</dt><dd class="col-sm-9">{{ ($producto['estado'] ?? false) ? 'Activo' : 'Inactivo' }}</dd>
    </dl>

    <a href="{{ route('admin.productos.edit', $producto['id']) }}" class="btn btn-primary">Editar producto</a>
</div>
@endsection
