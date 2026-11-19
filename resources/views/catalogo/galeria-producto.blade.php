<div class="row g-2">
    @foreach (['imagen' => 'Imagen principal', 'imagen_secundaria' => 'Imagen secundaria', 'imagen_terciaria' => 'Imagen terciaria'] as $campo => $etiqueta)
        @php
            $imagen = $producto[$campo] ?? null;
            $disponible = is_string($imagen)
                && filter_var($imagen, FILTER_VALIDATE_URL) !== false
                && in_array(strtolower((string) parse_url($imagen, PHP_URL_SCHEME)), ['http', 'https'], true);
        @endphp
        <figure class="{{ $loop->first ? 'col-12' : 'col-6' }} mb-0">
            <div class="ratio {{ $loop->first ? 'ratio-4x3' : 'ratio-1x1' }} rounded bg-light overflow-hidden">
                @if ($disponible)
                    <img src="{{ $imagen }}" alt="{{ $etiqueta }} de {{ $producto['nombre'] ?? 'producto' }}"
                         class="object-fit-contain p-2" loading="lazy">
                @else
                    <span class="d-flex align-items-center justify-content-center text-center text-muted p-2">Imagen no disponible</span>
                @endif
            </div>
            <figcaption class="small text-muted mt-1">{{ $etiqueta }}</figcaption>
        </figure>
    @endforeach
</div>
