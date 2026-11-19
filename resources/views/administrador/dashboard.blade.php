<div class="row g-3">
    @foreach ([
        ['label' => 'Administradores', 'route' => 'admin.administradores.index'],
        ['label' => 'Productos', 'route' => 'admin.productos.index'],
        ['label' => 'Proveedores', 'route' => 'admin.proveedores.index'],
        ['label' => 'Clientes', 'route' => 'admin.clientes.index'],
        ['label' => 'Pedidos', 'route' => 'admin.pedidos.index'],
    ] as $module)
        <div class="col-sm-6 col-lg-4">
            <a class="card h-100 text-decoration-none text-dark shadow-sm" href="{{ route($module['route']) }}">
                <div class="card-body">
                    <h2 class="h5 card-title">{{ $module['label'] }}</h2>
                    <span class="text-primary">Gestionar registros →</span>
                </div>
            </a>
        </div>
    @endforeach
</div>
