@extends('layouts.app')
@section('title', 'Detalle del pedido')
@section('content')
<section class="container py-4 py-lg-5">
    <a href="{{ route('cliente.orders.index') }}" class="link-secondary">Volver a Mis pedidos</a>
    <div class="d-flex flex-wrap align-items-center gap-3 mt-2 mb-4">
        <h1 class="display-6 fw-bold text-water-deep mb-0">Pedido #{{ $order['id'] }}</h1>
        @include('cliente.pedidos.estado')
    </div>
    @include('cliente.mensajes')
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card table-responsive shadow-sm">
                <table class="table align-middle mb-0">
                    <thead><tr><th scope="col">Producto</th><th scope="col">Cantidad</th><th scope="col">Precio original</th><th scope="col">Descuento</th></tr></thead>
                    <tbody>
                        @forelse ($order['productos_pedido'] ?? [] as $line)
                            <tr>
                                <th scope="row">{{ $line['producto']['nombre'] ?? 'Producto #'.$line['producto_id'] }}</th>
                                <td>{{ $line['cantidad'] }}</td>
                                <td class="text-nowrap">${{ number_format((float) $line['precio'], 2) }} MXN</td>
                                <td>{{ number_format((float) $line['descuento'], 2) }}{{ isset($order['estado_pedido']) ? '%' : '' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4">Este pedido no tiene renglones registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <aside class="col-lg-4">
            <div class="card shadow-sm"><div class="card-body">
                <h2 class="h5 text-water-deep">Resumen</h2>
                <dl class="product-facts mb-3">
                    <div><dt>Fecha</dt><dd>{{ $order['fecha'] }}</dd></div>
                    <div><dt>Método de pago</dt><dd>{{ $order['metodo_pago']['nombre'] ?? 'No disponible' }}</dd></div>
                    <div><dt>Descuento total</dt><dd>${{ number_format((float) $order['descuento'], 2) }} MXN</dd></div>
                    <div><dt>Total</dt><dd class="fw-bold">${{ number_format((float) $order['total'], 2) }} MXN</dd></div>
                        <div><dt>Pago</dt><dd>@include('cliente.pedidos.pago-estado', ['payment' => $order['pago'] ?? null])</dd></div>
                        @if (!empty($order['pago']['transaccion']))
                            <div><dt>Transacción</dt><dd>{{ $order['pago']['transaccion'] }}</dd></div>
                            <div><dt>Fecha de captura</dt><dd>{{ $order['pago']['capturado_at'] }}</dd></div>
                        @endif
                </dl>
                    @if (!empty($order['pago']))
                        <a class="btn btn-outline-water mb-2" href="{{ route('cliente.payments.show', $order['id']) }}">Consultar pago</a>
                    @elseif (($order['estado_pedido'] ?? null) === 'confirmado' && (float) $order['total'] > 0)
                        <a class="btn btn-water mb-2" href="{{ route('cliente.payments.show', $order['id']) }}">Pagar pedido</a>
                    @endif
                @if ($order['puede_cancelarse'])
                    <form method="POST" action="{{ route('cliente.orders.cancel', $order['id']) }}" data-order-submit data-confirm="¿Confirmas que quieres cancelar este pedido?">
                        @csrf
                        <button class="btn btn-outline-danger" data-pending-label="Cancelando…">Cancelar pedido</button>
                    </form>
                @elseif (is_string($order['motivo_no_cancelable'] ?? null))
                    <p class="small text-secondary mb-0">{{ $order['motivo_no_cancelable'] }}</p>
                @endif
            </div></div>
        </aside>
    </div>
</section>
@endsection
@include('cliente.pedidos.form-script')
