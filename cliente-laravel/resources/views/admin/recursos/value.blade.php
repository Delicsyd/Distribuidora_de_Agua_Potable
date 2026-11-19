@if ($value === null || $value === '')
    <span class="text-body-secondary">—</span>
@elseif (in_array($config[1], ['image', 'url'], true) && in_array(strtolower((string) parse_url((string) $value, PHP_URL_SCHEME)), ['http', 'https'], true))
    @if ($previewImage ?? false)
        <div data-product-media>
            <a href="{{ $value }}" target="_blank" rel="noopener noreferrer" class="d-inline-block" data-product-image-link>
                <img src="{{ $value }}" alt="{{ $config[0] }}" class="img-fluid rounded" style="max-height: 18rem" loading="lazy" data-product-image>
            </a>
            <span class="text-body-secondary d-none" data-product-image-fallback>Imagen no disponible</span>
        </div>
    @else
        <a href="{{ $value }}" target="_blank" rel="noopener noreferrer">Abrir imagen</a>
    @endif
@elseif (isset($config['options']))
    {{ $config['options'][is_bool($value) ? (int) $value : $value] ?? $value }}
@elseif (is_bool($value))
    {{ $value ? 'Sí' : 'No' }}
@else
    {{ $value }}
@endif
