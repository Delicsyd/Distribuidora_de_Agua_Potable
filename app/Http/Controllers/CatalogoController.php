<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class CatalogoController extends Controller
{
    public function index()
    {
        $productos = $this->solicitarProductos();
        $productos = array_map(fn (array $producto) => $this->agregarImagenCatalogo($producto), $productos);

        return view('catalogo.index', compact('productos'));
    }

    public function detalle(string $id)
    {
        $productos = $this->solicitarProductos($id);
        $producto = $this->agregarImagenCatalogo($productos);

        return view('catalogo.detalle', compact('producto'));
    }

    private function solicitarProductos(?string $id = null): array
    {
        $url = rtrim((string) config('services.api_admin.url'), '/').'/catalogo/productos';

        if ($id !== null) {
            $url .= '/'.$id;
        }

        try {
            $response = Http::acceptJson()
                ->connectTimeout(3)
                ->timeout(8)
                ->get($url);
        } catch (ConnectionException $exception) {
            report($exception);
            abort(503, 'El catálogo no está disponible temporalmente.');
        }

        if ($response->status() === 404 && $id !== null) {
            abort(404);
        }

        if (! $response->successful()) {
            abort(503, 'No fue posible consultar el catálogo.');
        }

        $products = $response->json('data');

        if ($id !== null) {
            if (! is_array($products)) {
                abort(503, 'La API devolvió una respuesta de catálogo no válida.');
            }

            return $products;
        }

        if (! is_array($products)) {
            abort(503, 'La API devolvió una respuesta de catálogo no válida.');
        }

        return $products;
    }

    private function agregarImagenCatalogo(array $producto): array
    {
        $producto['imagen_catalogo'] = ($producto['imagen'] ?? null)
            ?: ($producto['imagen_secundaria'] ?? null)
            ?: ($producto['imagen_terciaria'] ?? null)
            ?: $this->buscarImagenUnsplash($producto['nombre']);

        return $producto;
    }

    private function buscarImagenUnsplash(string $nombre): ?string
    {
        $accessKey = config('services.unsplash.access_key');

        if (! is_string($accessKey) || $accessKey === '') {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Client-ID '.$accessKey,
            ])->connectTimeout(3)
                ->timeout(8)
                ->get('https://api.unsplash.com/search/photos', [
                    'query' => 'drinking water '.$nombre,
                    'per_page' => 1,
                ]);
        } catch (ConnectionException $exception) {
            report($exception);

            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $image = data_get($response->json(), 'results.0.urls.regular');

        return is_string($image) ? $image : null;
    }
}
