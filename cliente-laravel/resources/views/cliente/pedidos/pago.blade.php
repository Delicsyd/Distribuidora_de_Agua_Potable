@extends('layouts.app')
@section('title', 'Pago del pedido')
@section('content')
<section class="container py-4 py-lg-5">
    <a href="{{ route('cliente.orders.show', $id) }}" class="link-secondary">Volver al pedido</a>
    <h1 class="display-6 fw-bold text-water-deep mt-2 mb-4">Pago del pedido #{{ $id }}</h1>
    @include('cliente.mensajes')
    @if (session('status'))
        <p class="alert alert-info" role="status">{{ session('status') }}</p>
    @endif
    @if ($returnMismatch)
        <p class="alert alert-warning">El retorno no coincide con la orden registrada. Puedes verificar el pago desde aquí.</p>
    @endif
    <div class="row">
        <div class="col-lg-7">
            <div class="card shadow-sm"><div class="card-body p-4">
                <dl class="product-facts mb-4">
                    <div><dt>Estado del pedido</dt><dd>@include('cliente.pedidos.estado')</dd></div>
                    <div><dt>Método seleccionado</dt><dd>{{ $order['metodo_pago']['nombre'] ?? 'No disponible' }}</dd></div>
                    <div><dt>Proveedor en línea</dt><dd>PayPal Sandbox</dd></div>
                    <div><dt>Importe</dt><dd class="fw-bold">${{ number_format((float) ($payment['importe'] ?? $order['total']), 2) }} {{ $payment['moneda'] ?? 'MXN' }}</dd></div>
                    <div><dt>Estado del pago</dt><dd>@include('cliente.pedidos.pago-estado')</dd></div>
                    @if (!empty($payment['transaccion']))
                        <div><dt>Transacción</dt><dd>{{ $payment['transaccion'] }}</dd></div>
                        <div><dt>Fecha de captura</dt><dd>{{ $payment['capturado_at'] ?? 'No disponible' }}</dd></div>
                    @endif
                </dl>
                <div class="d-flex flex-wrap gap-2">
                    @if ($canStart)
                        <form method="POST" action="{{ route('cliente.payments.start', $id) }}" data-order-submit>
                            @csrf
                            <button class="btn btn-water" data-pending-label="Abriendo PayPal…">Continuar a PayPal Sandbox</button>
                        </form>
                    @endif
                    @if ($canCapture)
                        <form id="payment-capture" method="POST" action="{{ route('cliente.payments.capture', $id) }}" data-order-submit>
                            @csrf
                            <button class="btn btn-outline-water" data-pending-label="Verificando pago…">Verificar pago</button>
                        </form>
                    @endif
                </div>
            </div></div>
        </div>
    </div>
</section>
@endsection
@include('cliente.pedidos.form-script')
@if ($autoCapture)
    @push('scripts')
        <script>document.getElementById('payment-capture').requestSubmit();</script>
    @endpush
@endif
