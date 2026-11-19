<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', $__env->yieldContent('titulo', 'Administración')) | Distribuidora de Agua Potable</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-vh-100 bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="{{ route('admin.inicio') }}">Distribuidora · Administración</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#admin-navigation" aria-controls="admin-navigation" aria-expanded="false" aria-label="Abrir menú">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="admin-navigation">
                <div class="navbar-nav me-auto">
                    <a class="nav-link" href="{{ route('admin.administradores.index') }}">Administradores</a>
                    <a class="nav-link" href="{{ route('admin.productos.index') }}">Productos</a>
                    <a class="nav-link" href="{{ route('admin.proveedores.index') }}">Proveedores</a>
                    <a class="nav-link" href="{{ route('admin.clientes.index') }}">Clientes</a>
                    <a class="nav-link" href="{{ route('admin.pedidos.index') }}">Pedidos</a>
                    <div class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Otros módulos
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="{{ route('roles.listar') }}">Roles</a></li>
                            <li><a class="dropdown-item" href="{{ route('categorias.listar') }}">Categorías</a></li>
                            <li><a class="dropdown-item" href="{{ route('presentaciones.listar') }}">Presentaciones</a></li>
                            <li><a class="dropdown-item" href="{{ route('marcas.listar') }}">Marcas</a></li>
                            <li><a class="dropdown-item" href="{{ route('direcciones.listar') }}">Direcciones</a></li>
                            <li><a class="dropdown-item" href="{{ route('metodos-pago.listar') }}">Métodos de pago</a></li>
                            <li><a class="dropdown-item" href="{{ route('productos-pedido.listar') }}">Productos de pedido</a></li>
                            <li><a class="dropdown-item" href="{{ route('repartidores.listar') }}">Repartidores</a></li>
                            <li><a class="dropdown-item" href="{{ route('entregas.listar') }}">Entregas</a></li>
                            <li><a class="dropdown-item" href="{{ route('usuarios.listar') }}">Usuarios</a></li>
                        </ul>
                    </div>
                </div>
            </div>
            <form action="{{ route('admin.logout') }}" method="POST" class="ms-lg-3 my-2 my-lg-0 flex-shrink-0">
                @csrf
                <button type="submit" class="btn btn-outline-light">Cerrar sesión</button>
            </form>
        </div>
    </nav>

    <main class="container py-4">
        @yield('content', $__env->yieldContent('contenido'))
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
