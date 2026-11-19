@extends('layouts.app')

@section('title', 'Catálogo')

@section('content')
    <section class="page-heading">
        <div class="container py-5">
            <h1 class="display-5 fw-bold text-water-deep mb-2">Catálogo de productos</h1>
            <p class="lead text-secondary mb-0">Consulta los precios de las presentaciones disponibles.</p>
        </div>
    </section>

    <section class="container py-5">
        @if (count($products) === 0)
            <div class="empty-state text-center">
                <h2 class="h4 fw-bold text-water-deep">No hay productos disponibles</h2>
                <p class="text-secondary mb-0">Vuelve a consultar más adelante.</p>
            </div>
        @else
            <div class="row g-4">
                @foreach ($products as $product)
                    <div class="col-sm-6 col-lg-4 col-xl-3">
                        <article class="product-card h-100">
                            <a class="product-card-gallery" href="{{ route('catalog.show', $product['id']) }}" aria-label="Ver {{ $product['nombre'] }}">
                                @foreach (['principal' => 'Imagen principal', 'secundaria' => 'Imagen secundaria', 'terciaria' => 'Imagen terciaria'] as $position => $label)
                                    @php($image = $product['image_urls'][$position])
                                    <div @class(['product-card-image', 'product-card-image-main' => $loop->first]) data-product-media>
                                        @if ($image)
                                            <img data-product-image src="{{ $image }}" alt="{{ $label }} de {{ $product['nombre'] }}" loading="lazy">
                                        @endif
                                        <span @class(['image-placeholder', 'd-none' => $image]) data-product-image-fallback>Imagen no disponible</span>
                                    </div>
                                @endforeach
                            </a>
                            <div class="product-card-body">
                                <span class="product-availability {{ (int) $product['existencia'] > 0 ? 'is-available' : 'is-unavailable' }}">
                                    {{ (int) $product['existencia'] > 0 ? 'Disponible' : 'Agotado' }}
                                </span>
                                <h2 class="h5 fw-bold mt-2 mb-2">
                                    <a class="product-title-link" href="{{ route('catalog.show', $product['id']) }}">{{ $product['nombre'] }}</a>
                                </h2>
                                <p class="product-description text-secondary">
                                    {{ $product['descripcion'] ?? 'Descripción no disponible.' }}
                                </p>
                                <div class="d-flex justify-content-between align-items-center gap-2 mt-auto">
                                    <span class="product-price">${{ number_format((float) $product['precio'], 2) }} <small>MXN</small></span>
                                    <a class="btn btn-outline-water btn-sm" href="{{ route('catalog.show', $product['id']) }}">Ver detalle</a>
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
