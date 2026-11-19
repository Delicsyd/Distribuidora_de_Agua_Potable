<?php

namespace App\Http\Controllers;

use App\Services\PublicCatalogService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use UnexpectedValueException;

class CatalogController extends Controller
{
    public function index(PublicCatalogService $catalog): View|Response
    {
        try {
            $products = array_map(
                fn (array $product): array => $this->withImageUrls($product),
                $catalog->products()
            );
        } catch (ConnectionException $exception) {
            return $this->catalogError($exception, 'No fue posible conectar con el catálogo.', 503);
        } catch (RequestException|UnexpectedValueException $exception) {
            return $this->catalogError($exception, 'El catálogo no está disponible en este momento.', 502);
        }

        return view('catalog.index', ['products' => $products]);
    }

    public function show(string $id, PublicCatalogService $catalog): View|Response
    {
        try {
            $product = $catalog->product($id);
        } catch (ConnectionException $exception) {
            return $this->catalogError($exception, 'No fue posible conectar con el catálogo.', 503);
        } catch (RequestException|UnexpectedValueException $exception) {
            return $this->catalogError($exception, 'El catálogo no está disponible en este momento.', 502);
        }

        if ($product === null) {
            return response()->view('catalog.not-found', [], 404);
        }

        return view('catalog.show', [
            'product' => $this->withImageUrls($product),
        ]);
    }

    private function withImageUrls(array $product): array
    {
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

    private function catalogError(
        ConnectionException|RequestException|UnexpectedValueException $exception,
        string $message,
        int $status
    ): Response {
        Log::warning('La consulta al catálogo público falló.', [
            'exception' => $exception::class,
            'status' => $status,
        ]);

        return response()->view('catalog.unavailable', ['message' => $message], $status);
    }
}
