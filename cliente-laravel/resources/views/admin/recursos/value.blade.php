@if ($value === null || $value === '')
    <span class="text-body-secondary">—</span>
@elseif (in_array($config[1], ['image', 'url'], true) && in_array(strtolower((string) parse_url((string) $value, PHP_URL_SCHEME)), ['http', 'https'], true))
    <a href="{{ $value }}" target="_blank" rel="noopener noreferrer">Abrir imagen</a>
@elseif (isset($config['options']))
    {{ $config['options'][is_bool($value) ? (int) $value : $value] ?? $value }}
@elseif (is_bool($value))
    {{ $value ? 'Sí' : 'No' }}
@else
    {{ $value }}
@endif
