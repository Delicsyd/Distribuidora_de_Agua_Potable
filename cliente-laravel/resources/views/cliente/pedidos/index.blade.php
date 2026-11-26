@extends('layouts.app')
@section('title', 'Mis pedidos')
@section('content')
<section class="container py-4 py-lg-5">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <h1 class="display-6 fw-bold text-water-deep mb-0">{{ $paymentsOnly ? 'Mis pagos' : 'Mis pedidos' }}</h1>
        <a href="{{ route('cart.index') }}" class="btn btn-outline-water">Ver carrito</a>
    </div>
    @include('cliente.mensajes')
    @if (! is_array($orders))
        <p class="alert alert-danger" role="alert">No fue posible cargar tus pedidos. Intenta nuevamente.</p>
    @elseif ($orders === [])
        <p class="text-secondary">No hay pedidos en esta página.</p>
    @else
        <div class="table-responsive card shadow-sm">
            <table class="table align-middle mb-0">
                <thead><tr><th scope="col">Pedido</th><th scope="col">Fecha</th><th scope="col">Método de pago</th><th scope="col">Total</th><th scope="col">Estado</th><th scope="col">Pago</th><th scope="col">Detalle</th></tr></thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <th scope="row">#{{ $order['id'] }}</th>
                            <td>{{ $order['fecha'] }}</td>
                            <td>{{ $order['metodo_pago']['nombre'] ?? 'No disponible' }}</td>
                            <td class="text-nowrap">${{ number_format((float) $order['total'], 2) }} MXN</td>
                            <td>@include('cliente.pedidos.estado')</td>
                            <td>
                                @include('cliente.pedidos.pago-estado', ['payment' => $order['pago'] ?? null])
                                @if (!empty($order['pago']))
                                    <a class="d-block" href="{{ route('cliente.payments.show', $order['id']) }}">Consultar pago</a>
                                @elseif (($order['estado_pedido'] ?? null) === 'confirmado' && (float) $order['total'] > 0)
                                    <a class="d-block" href="{{ route('cliente.payments.show', $order['id']) }}">Pagar pedido</a>
                                @endif
                            </td>
                            <td><a class="btn btn-sm btn-outline-water" href="{{ route('cliente.orders.show', $order['id']) }}">Ver detalle</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    @if (is_array($orders) && ($page > 1 || $lastPage > 1))
        <nav class="d-flex flex-wrap gap-3 align-items-center mt-4" aria-label="Páginas de pedidos">
            @if ($page > 1)
                <a class="btn btn-outline-water" href="{{ route('cliente.orders.index', ['page' => $page - 1] + ($paymentsOnly ? ['pagos' => 1] : [])) }}">Anterior</a>
            @endif
            <span class="small text-secondary">Página {{ $page }} de {{ $lastPage }}</span>
            @if ($page < $lastPage)
                <a class="btn btn-outline-water" href="{{ route('cliente.orders.index', ['page' => $page + 1] + ($paymentsOnly ? ['pagos' => 1] : [])) }}">Siguiente</a>
            @endif
        </nav>
    @endif
</section>
@endsection
