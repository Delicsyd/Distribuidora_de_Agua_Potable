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
            $products = $catalog->products();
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

        return view('catalog.show', compact('product'));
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
