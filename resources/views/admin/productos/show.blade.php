<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Detalles del producto</h2>
        <a href="{{ route('admin.productos.index') }}" class="btn btn-secondary">
            Volver
        </a>
    </div>

    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body">
            <h4>{{ $producto['nombre'] ?? 'Sin nombre' }}</h4>

            @if (!empty($producto['imagen']))
                <img src="{{ $producto['imagen'] }}"
                     alt="Imagen del producto"
                     class="img-fluid rounded mb-3"
                     style="max-width: 250px;">
            @else
                <p class="text-muted">Sin imagen disponible</p>
            @endif

            <table class="table table-bordered">
                <tr>
                    <th>ID</th>
                    <td>{{ $producto['id'] ?? '-' }}</td>
                </tr>
                <tr>
                    <th>Descripción</th>
                    <td>{{ $producto['descripcion'] ?? '-' }}</td>
                </tr>
                <tr>
                    <th>Categoría</th>
                    <td>{{ $producto['categoria_id'] ?? '-' }}</td>
                </tr>
                <tr>
                    <th>Presentación</th>
                    <td>{{ $producto['presentacion_id'] ?? '-' }}</td>
                </tr>
                <tr>
                    <th>Marca</th>
                    <td>{{ $producto['marca_id'] ?? '-' }}</td>
                </tr>
                <tr>
                    <th>Precio</th>
                    <td>${{ number_format((float) ($producto['precio'] ?? 0), 2) }}</td>
                </tr>
                <tr>
                    <th>Existencia</th>
                    <td>{{ $producto['existencia'] ?? 0 }}</td>
                </tr>
                <tr>
                    <th>Descuento</th>
                    <td>{{ $producto['descuento'] ?? 0 }}</td>
                </tr>
                <tr>
                    <th>Estado</th>
                    <td>{{ ($producto['estado'] ?? false) ? 'Activo' : 'Inactivo' }}</td>
                </tr>
            </table>

            <a href="{{ route('admin.productos.edit', $producto['id']) }}"
               class="btn btn-primary">
                Editar producto
            </a>
        </div>
    </div>
</div>

