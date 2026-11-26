@extends('layouts.app')

@section('title', 'Carrito de compras')

@section('content')
    <section class="container py-5">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <h1 class="display-6 fw-bold text-water-deep mb-0">Carrito de compras</h1>
            <a class="btn btn-outline-water" href="{{ route('catalog.index') }}">Continuar al catálogo</a>
        </div>

        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif
        @if ($apiUnavailable)
            <div class="alert alert-warning" role="alert">
                No pudimos consultar todos los productos en la API. Tus cantidades siguen guardadas.
                <a class="alert-link" href="{{ route('cart.index') }}">Intentar de nuevo</a>
            </div>
        @endif

        @if ($items === [])
            <div class="empty-state text-center">
                <h2 class="h4 fw-bold text-water-deep mb-0">Tu carrito está vacío</h2>
            </div>
        @else
            <div class="row g-4 align-items-start">
                <div class="col-lg-8">
                    <div class="vstack gap-3">
                        @foreach ($items as $item)
                            @php
                                $product = $item['product'];
                                $image = $product['image_urls']['principal'] ?? null;
                            @endphp
                            <article class="card shadow-sm">
                                <div class="card-body">
                                    <div class="d-flex flex-wrap align-items-center gap-3">
                                        <div class="cart-item-image border rounded" data-product-media>
                                            @if ($image)
                                                <img class="p-1" data-product-image src="{{ $image }}" alt="{{ $product['nombre'] }}" loading="lazy">
                                            @endif
                                            <span @class(['small text-secondary text-center p-2', 'd-none' => $image]) data-product-image-fallback>Imagen no disponible</span>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h2 class="h5 fw-bold text-water-deep mb-1">
                                                @if ($item['canUpdate'])
                                                    <a class="product-title-link" href="{{ route('catalog.show', $item['id']) }}">{{ $product['nombre'] }}</a>
                                                @else
                                                    {{ $product['nombre'] ?? 'Producto #'.$item['id'] }}
                                                @endif
                                            </h2>
                                            @if ($item['unitPrice'] !== null)
                                                <p class="text-secondary mb-0">Precio unitario ${{ number_format($item['unitPrice'] / 100, 2) }} MXN</p>
                                            @endif
                                            @if ($item['error'])
                                                <p class="text-warning-emphasis mb-0">{{ $item['error'] }}</p>
                                            @endif
                                        </div>
                                        @if ($item['subtotal'] !== null)
                                            <div>
                                                <span class="d-block small text-secondary">Subtotal</span>
                                                <strong class="text-water-deep">${{ number_format($item['subtotal'] / 100, 2) }} MXN</strong>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="d-flex flex-wrap align-items-end gap-2 mt-3">
                                        @if ($item['canUpdate'])
                                            <form class="d-flex flex-wrap align-items-end gap-2" method="POST" action="{{ route('cart.update', $item['id']) }}">
                                                @csrf
                                                @method('PATCH')
                                                <div>
                                                    <label class="form-label" for="quantity-{{ $item['id'] }}">Cantidad</label>
                                                    <input class="form-control cart-quantity" id="quantity-{{ $item['id'] }}"
                                                        name="quantity" type="number" min="1" max="{{ (int) $product['existencia'] }}" step="1"
                                                        value="{{ $item['quantity'] }}" required>
                                                </div>
                                                <button class="btn btn-outline-water" type="submit">Actualizar</button>
                                            </form>
                                        @else
                                            <p class="text-secondary mb-0 me-2">Cantidad {{ $item['quantity'] }}</p>
                                        @endif
                                        <form class="ms-sm-auto" method="POST" action="{{ route('cart.remove', $item['id']) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-outline-danger" type="submit"
                                                aria-label="Eliminar {{ $product['nombre'] ?? 'producto #'.$item['id'] }}">Eliminar</button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>

                <aside class="col-lg-4" aria-label="Resumen del carrito">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h2 class="h5 fw-bold text-water-deep">Resumen</h2>
                            <dl class="product-facts mb-3">
                                <div>
                                    <dt>Unidades</dt>
                                    <dd>{{ $totalUnits }}</dd>
                                </div>
                                <div>
                                    <dt>Total general</dt>
                                    <dd class="fw-bold">
                                        @if ($total !== null)
                                            ${{ number_format($total / 100, 2) }} MXN
                                        @else
                                            No disponible
                                        @endif
                                    </dd>
                                </div>
                            </dl>
                            <a href="{{ route('cliente.orders.confirm') }}" class="btn btn-water w-100 mb-3">Revisar y confirmar pedido</a>
                            <form method="POST" action="{{ route('cart.clear') }}">
                                @csrf
                                <button class="btn btn-outline-danger" type="submit">Vaciar carrito</button>
                            </form>
                        </div>
                    </div>
                </aside>
            </div>
        @endif
    </section>
@endsection
