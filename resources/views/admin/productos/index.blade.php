@extends('layouts.admin')

@section('title', 'Productos')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="h2 mb-0">Administración de productos</h1>
    <a class="btn btn-primary" href="{{ route('admin.productos.create') }}">Registrar producto</a>
</div>

@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif
@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="table-responsive bg-white rounded shadow-sm">
    <table class="table table-hover align-middle mb-0">
        <thead>
            <tr>
                <th>ID</th>
                <th>Imagen</th>
                <th>Nombre</th>
                <th>Precio</th>
                <th>Existencia</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($productos as $producto)
                <tr>
                    <td>{{ $producto['id'] ?? '' }}</td>
                    <td>
                        @if (!empty($producto['imagen']))
                            <img src="{{ $producto['imagen'] }}" alt="Producto" style="width: 65px; height: 65px; object-fit: cover;">
                        @else
                            Sin imagen
                        @endif
                    </td>
                    <td>{{ $producto['nombre'] ?? '' }}</td>
                    <td>${{ number_format((float) ($producto['precio'] ?? 0), 2) }}</td>
                    <td>{{ $producto['existencia'] ?? 0 }}</td>
                    <td>{{ !empty($producto['estado']) ? 'Activo' : 'Inactivo' }}</td>
                    <td>
                        <div class="d-flex gap-2 flex-wrap">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.productos.show', $producto['id']) }}">Ver</a>
                            <a class="btn btn-sm btn-primary" href="{{ route('admin.productos.edit', $producto['id']) }}">Editar</a>
                            <form action="{{ route('admin.productos.destroy', $producto['id']) }}" method="POST" onsubmit="return confirm('¿Estás seguro de eliminar este producto?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted">No hay productos registrados.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
