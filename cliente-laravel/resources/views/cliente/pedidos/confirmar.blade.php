@extends('layouts.app')
@section('title', 'Confirmar pedido')
@section('content')
<section class="container py-4 py-lg-5">
    <a href="{{ route('cart.index') }}" class="link-secondary">Volver al carrito</a>
    <h1 class="display-6 fw-bold text-water-deep mt-2 mb-4">Confirmar pedido</h1>
    @include('cliente.mensajes')
    @if ($retry)
        <p class="alert alert-info">Hay un intento pendiente. Reintenta con el mismo método de pago para recuperar su resultado.</p>
    @elseif (! $available)
        <p class="alert alert-warning">Algunos productos no tienen el precio o las existencias requeridas. Revisa tu carrito.</p>
    @endif
    @if ($cartChanged)
        <p class="alert alert-warning">El intento usa las cantidades originales. Los cambios en tu carrito se conservarán cuando se resuelva.</p>
    @endif
    <div class="row g-4">
        <div class="col-lg-8">
            <ul class="list-group shadow-sm">
                @foreach ($items as $item)
                    <li class="list-group-item p-3 d-flex flex-wrap align-items-center gap-3">
                        <div data-product-media>
                            @if ($image = $item['product']['image_urls']['principal'] ?? null)
                                <img src="{{ $image }}" width="72" height="72" alt="" class="rounded object-fit-contain" data-product-image>
                            @endif
                            <span @class(['badge text-bg-light', 'd-none' => $image]) data-product-image-fallback>Sin imagen</span>
                        </div>
                        <div class="flex-grow-1">
                            <h2 class="h6 mb-1">{{ $item['product']['nombre'] ?? 'Producto #'.$item['id'] }}</h2>
                            <p class="small mb-0">Cantidad {{ $item['quantity'] }}</p>
                            @if ($item['valid'])
                                <p class="small mb-0">Precio unitario ${{ number_format($item['price'] / 100, 2) }} MXN · Descuento {{ number_format($item['percent'] / 100, 2) }}%</p>
                            @else
                                <p class="small text-danger mb-0">Importe o existencias no disponibles</p>
                            @endif
                        </div>
                        @if ($item['valid'])
                            <div><span class="small d-block">Subtotal con descuento</span><strong>${{ number_format($item['subtotal'] / 100, 2) }} MXN</strong></div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
        <aside class="col-lg-4">
            <div class="card shadow-sm"><div class="card-body">
                <h2 class="h5 text-water-deep">Resumen</h2>
                <dl class="product-facts mb-3">
                    <div><dt>Subtotal</dt><dd>{{ $available ? '$'.number_format(($total + $discountTotal) / 100, 2).' MXN' : 'No disponible' }}</dd></div>
                    <div><dt>Descuento total</dt><dd>{{ $available ? '$'.number_format($discountTotal / 100, 2).' MXN' : 'No disponible' }}</dd></div>
                    <div><dt>Total estimado</dt><dd class="fw-bold">{{ $available ? '$'.number_format($total / 100, 2).' MXN' : 'No disponible' }}</dd></div>
                </dl>
                <p class="small text-secondary">La API confirma el precio y las existencias al registrar el pedido.</p>
                @if ($attempt['state'] === 'conflict')
                    <p>La clave del intento ya corresponde a otro contenido.</p>
                    <a href="{{ route('cliente.orders.index') }}">Consultar Mis pedidos</a>
                @elseif ($retry || ($available && $methods !== []))
                    <form method="POST" action="{{ route('cliente.orders.store') }}" data-order-submit>
                        @csrf
                        <input type="hidden" name="intento" value="{{ $attempt['key'] }}">
                        @if ($retry)
                            <p class="small">Método de pago: {{ collect($methods)->firstWhere('id', $attempt['payment'])['nombre'] ?? 'seleccionado en el intento anterior' }}</p>
                        @else
                            <label for="metodo_pago_id" class="form-label">Método de pago</label>
                            <select name="metodo_pago_id" id="metodo_pago_id" @class(['form-select', 'is-invalid' => $errors->has('metodo_pago_id')]) required>
                                <option value="">Selecciona un método</option>
                                @foreach ($methods as $method)
                                    <option value="{{ $method['id'] }}" @selected((string) old('metodo_pago_id') === (string) $method['id'])>{{ $method['nombre'] }}</option>
                                @endforeach
                            </select>
                            @error('metodo_pago_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        @endif
                        <button type="submit" class="btn btn-water w-100 mt-3" data-pending-label="Confirmando…">{{ $retry ? 'Reintentar confirmación' : 'Confirmar pedido' }}</button>
                    </form>
                @elseif ($methods === [])
                    <p class="text-danger mb-0">No hay métodos de pago disponibles.</p>
                @endif
            </div></div>
        </aside>
    </div>
</section>
@endsection
@include('cliente.pedidos.form-script')
