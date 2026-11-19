<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class PublicCatalogService
{
    /**
     * @return array<int, array<string, mixed>>
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function products(): array
    {
        $data = $this->get('catalogo/productos')->throw()->object()->data ?? null;

        if (! is_array($data)) {
            throw new UnexpectedValueException('La respuesta del catálogo no contiene una lista de productos.');
        }

        return array_map($this->normalizeProduct(...), $data);
    }

    /**
     * @return array<string, mixed>|null
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function product(string $id): ?array
    {
        $response = $this->get('catalogo/productos/'.rawurlencode($id));

        if ($response->notFound()) {
            return null;
        }

        return $this->normalizeProduct($response->throw()->object()->data ?? null);
    }

    /** @return array<string, mixed> */
    private function normalizeProduct(mixed $data): array
    {
        if (! is_object($data)) {
            throw new UnexpectedValueException('La respuesta del catálogo contiene un producto inválido.');
        }

        $product = (array) $data;
        $id = $product['id'] ?? null;

        if ((! is_int($id) && ! is_string($id))
            || ! ctype_digit((string) $id)
            || ! is_string($product['nombre'] ?? null)
            || trim($product['nombre']) === ''
            || ! is_numeric($product['precio'] ?? null)
            || ! is_numeric($product['existencia'] ?? null)
            || (isset($product['descripcion']) && ! is_string($product['descripcion']))
        ) {
            throw new UnexpectedValueException('La respuesta del catálogo contiene un producto inválido.');
        }

        $product['image_urls'] = [
            'principal' => $this->safeImageUrl($product['imagen'] ?? null),
            'secundaria' => $this->safeImageUrl($product['imagen_secundaria'] ?? null),
            'terciaria' => $this->safeImageUrl($product['imagen_terciaria'] ?? null),
        ];

        return $product;
    }

    private function safeImageUrl(mixed $url): ?string
    {
        if (! is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        // Legacy sample URLs on example.com do not contain product images.
        if ($host === 'example.com' || ! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        return $url;
    }

    private function get(string $path): Response
    {
        return Http::baseUrl(rtrim((string) config('services.api.base_url'), '/'))
            ->acceptJson()
            ->connectTimeout(3)
            ->timeout(8)
            ->get($path);
    }
}
