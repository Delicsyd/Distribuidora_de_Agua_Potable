@extends('layouts.admin')

@section('title', 'Panel administrativo')

@section('content')
<div class="mb-4">
    <h1>Panel administrativo</h1>
    <p class="text-muted">Selecciona una sección para gestionar sus registros.</p>
</div>

@php
    $modulos = [
        ['label' => 'Administradores', 'route' => 'admin.administradores.index'],
        ['label' => 'Productos', 'route' => 'admin.productos.index'],
        ['label' => 'Proveedores', 'route' => 'admin.proveedores.index'],
        ['label' => 'Clientes', 'route' => 'admin.clientes.index'],
        ['label' => 'Pedidos', 'route' => 'admin.pedidos.index'],
        ['label' => 'Categorías', 'route' => 'admin.categorias.index'],
        ['label' => 'Presentaciones', 'route' => 'admin.presentaciones.index'],
        ['label' => 'Marcas', 'route' => 'admin.marcas.index'],
        ['label' => 'Direcciones', 'route' => 'admin.direcciones.index'],
        ['label' => 'Métodos de pago', 'route' => 'admin.metodos-pago.index'],
        ['label' => 'Productos de pedido', 'route' => 'admin.productos-pedido.index'],
        ['label' => 'Repartidores', 'route' => 'admin.repartidores.index'],
        ['label' => 'Entregas', 'route' => 'admin.entregas.index'],
        ['label' => 'Usuarios', 'route' => 'admin.usuarios.index'],
        ['label' => 'Roles', 'route' => 'admin.roles.index'],
    ];
@endphp

<div class="row g-3">
    @foreach ($modulos as $modulo)
        <div class="col-sm-6 col-lg-4">
            <a class="card h-100 text-decoration-none text-dark shadow-sm" href="{{ route($modulo['route']) }}">
                <div class="card-body">
                    <h2 class="h5 card-title">{{ $modulo['label'] }}</h2>
                    <span class="text-primary">Gestionar registros →</span>
                </div>
            </a>
        </div>
    @endforeach
</div>
@endsection
