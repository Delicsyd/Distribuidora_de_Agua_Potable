@extends('layouts.app')

@section('title', $product['nombre'])

@section('content')
    <section class="container py-5">
        <a class="back-link" href="{{ route('catalog.index') }}">Volver al catálogo</a>

        <article class="product-detail mt-3">
            <div class="row g-0">
                <div class="col-lg-6">
                    <div class="product-gallery">
                        @foreach (['principal' => 'Imagen principal', 'secundaria' => 'Imagen secundaria', 'terciaria' => 'Imagen terciaria'] as $position => $label)
                            <figure @class(['product-gallery-image', 'product-gallery-main' => $position === 'principal']) data-product-media>
                                @if ($image = $product['image_urls'][$position])
                                    <a data-product-image-link href="{{ $image }}" target="_blank" rel="noopener noreferrer" aria-label="Abrir {{ strtolower($label) }} de {{ $product['nombre'] }}">
                                        <img data-product-image src="{{ $image }}" alt="{{ $label }} de {{ $product['nombre'] }}">
                                    </a>
                                @endif
                                <span @class(['product-gallery-placeholder', 'd-none' => $image]) data-product-image-fallback>{{ $label }} no disponible</span>
                            </figure>
                        @endforeach
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="product-detail-content">
                        <span class="product-availability {{ (int) $product['existencia'] > 0 ? 'is-available' : 'is-unavailable' }}">
                            {{ (int) $product['existencia'] > 0 ? 'Disponible' : 'Agotado' }}
                        </span>
                        <h1 class="display-6 fw-bold text-water-deep mt-3">{{ $product['nombre'] }}</h1>
                        <p class="product-detail-price">${{ number_format((float) $product['precio'], 2) }} <small>MXN</small></p>
                        <div class="product-detail-description">
                            {{ $product['descripcion'] ?? 'Descripción no disponible.' }}
                        </div>
                        <dl class="product-facts mt-4">
                            <div>
                                <dt>Existencia</dt>
                                <dd>{{ number_format((int) $product['existencia']) }} {{ (int) $product['existencia'] === 1 ? 'unidad' : 'unidades' }}</dd>
                            </div>
                        </dl>
                        @if ($errors->any())
                            <div class="alert alert-danger mt-3" role="alert">
                                {{ $errors->first() }}
                            </div>
                        @endif
                        @if ((int) $product['existencia'] > 0)
                            <form class="d-flex flex-wrap align-items-end gap-3 mt-4" method="POST" action="{{ route('cart.store', $product['id']) }}">
                                @csrf
                                <div>
                                    <label class="form-label" for="cart-quantity">Cantidad</label>
                                    <input class="form-control cart-quantity" id="cart-quantity" name="quantity" type="number" value="1"
                                        min="1" max="{{ (int) $product['existencia'] }}" step="1" required>
                                </div>
                                <button class="btn btn-water" type="submit">Agregar al carrito</button>
                            </form>
                        @else
                            <button class="btn btn-water mt-4" type="button" disabled>Agregar al carrito</button>
                        @endif
                    </div>
                </div>
            </div>
        </article>
    </section>
@endsection
