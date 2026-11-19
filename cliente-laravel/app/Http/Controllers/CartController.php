<?php

namespace App\Http\Controllers;

use App\Services\PublicCatalogService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use UnexpectedValueException;

class CartController extends Controller
{
    public function __construct(private readonly PublicCatalogService $catalog) {}

    public function index(Request $request): View
    {
        $cart = $request->session()->get('cart', []);
        $products = [];
        $apiUnavailable = false;

        if ($cart !== []) {
            try {
                $products = array_column($this->catalog->products(), null, 'id');
            } catch (ConnectionException|RequestException|UnexpectedValueException) {
                $apiUnavailable = true;
            }
        }

        $items = [];
        $total = 0;
        foreach ($cart as $id => $quantity) {
            $product = $products[$id] ?? null;
            if ($product !== null && ! $this->isActive($product)) {
                $product = null;
            }

            $stock = (int) ($product['existencia'] ?? 0);
            $unitPrice = $product === null ? null : $this->priceInCents($product['precio']);
            $error = match (true) {
                $apiUnavailable => 'Datos del producto sin verificar.',
                $product === null => 'Este producto ya no está disponible.',
                $quantity > $stock => $this->stockMessage($stock),
                $unitPrice === null || ($unitPrice > 0 && $quantity > intdiv(PHP_INT_MAX, $unitPrice)) =>
                    'No fue posible calcular el subtotal.',
                default => null,
            };

            $subtotal = $error === null ? $unitPrice * $quantity : null;
            $total = $total !== null && $subtotal !== null && $subtotal <= PHP_INT_MAX - $total
                ? $total + $subtotal
                : null;
            $items[] = [
                'id' => $id,
                'quantity' => $quantity,
                'product' => $product,
                'unitPrice' => $unitPrice,
                'subtotal' => $subtotal,
                'error' => $error,
                'canUpdate' => $stock > 0,
            ];
        }

        $totalUnits = array_sum($cart);

        return view('cart.index', compact('items', 'totalUnits', 'total', 'apiUnavailable'));
    }

    public function store(Request $request, string $id): RedirectResponse
    {
        return $this->saveQuantity($request, $id, increment: true);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        return $this->saveQuantity($request, $id, increment: false);
    }

    public function remove(Request $request, string $id): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        if (! isset($cart[$id])) {
            return to_route('cart.index')->withErrors(['cart' => 'El producto no está en el carrito.']);
        }

        unset($cart[$id]);
        $request->session()->put('cart', $cart);

        return to_route('cart.index')->with('success', 'Producto eliminado del carrito.');
    }

    public function clear(Request $request): RedirectResponse
    {
        $request->session()->forget('cart');

        return to_route('cart.index')->with('success', 'Carrito vaciado.');
    }

    private function saveQuantity(Request $request, string $id, bool $increment): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        if (! $increment && ! isset($cart[$id])) {
            return to_route('cart.index')->withErrors(['cart' => 'El producto no está en el carrito.']);
        }

        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:2147483647'],
        ], [
            'quantity.required' => 'Escribe la cantidad.',
            'quantity.integer' => 'La cantidad debe ser un número entero.',
            'quantity.min' => 'La cantidad debe ser mayor que cero.',
            'quantity.max' => 'La cantidad supera el máximo admitido.',
        ]);
        $quantity = (int) $data['quantity'] + ($increment ? ($cart[$id] ?? 0) : 0);

        try {
            $product = $this->catalog->product($id);
        } catch (ConnectionException|RequestException|UnexpectedValueException) {
            throw ValidationException::withMessages([
                'cart' => 'No fue posible consultar el producto en la API. Intenta nuevamente.',
            ]);
        }

        if ($product === null || (string) $product['id'] !== $id || ! $this->isActive($product)) {
            throw ValidationException::withMessages(['cart' => 'Este producto ya no está disponible.']);
        }

        $stock = (int) $product['existencia'];
        if ($quantity > $stock) {
            throw ValidationException::withMessages(['quantity' => $this->stockMessage($stock)]);
        }

        $cart[$id] = $quantity;
        $request->session()->put('cart', $cart);

        return to_route('cart.index')->with('success', $increment ? 'Producto agregado al carrito.' : 'Cantidad actualizada.');
    }

    private function isActive(array $product): bool
    {
        return filter_var($product['estado'] ?? true, FILTER_VALIDATE_BOOLEAN);
    }

    private function stockMessage(int $stock): string
    {
        return match (true) {
            $stock <= 0 => 'Este producto está agotado.',
            $stock === 1 => 'Solo queda 1 unidad en existencia.',
            default => "Solo quedan {$stock} unidades en existencia.",
        };
    }

    private function priceInCents(mixed $price): ?int
    {
        $cents = round((float) $price * 100);

        return $cents >= 0 && $cents < PHP_INT_MAX ? (int) $cents : null;
    }
}
