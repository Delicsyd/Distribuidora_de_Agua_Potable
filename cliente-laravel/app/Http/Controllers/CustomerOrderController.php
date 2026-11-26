<?php

namespace App\Http\Controllers;

use App\Services\ApiCustomerService;
use App\Services\CustomerSessionService;
use App\Services\PublicCatalogService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use UnexpectedValueException;

class CustomerOrderController extends Controller
{
    private const ATTEMPT = 'customer_checkout';

    public function __construct(
        private readonly ApiCustomerService $api,
        private readonly CustomerSessionService $sessions,
        private readonly PublicCatalogService $catalog,
    ) {}

    public function confirm(Request $request): View|RedirectResponse
    {
        $cart = $this->cart($request);
        $attempt = $this->attempt($request);
        if (($attempt['state'] ?? null) === 'confirmed') {
            return $this->finish($request, $attempt);
        }
        if ($cart === [] && ! isset($attempt['payment'])) {
            return to_route('cart.index');
        }

        $response = $this->api->paymentMethods($this->sessions->token($request));
        if ($denied = $this->denied($request, $response)) {
            return $denied;
        }

        $methods = $response->successful() ? $response->json('data') : null;
        $methods = is_array($methods) ? array_values(array_filter($methods, fn ($method) =>
            is_array($method) && filter_var($method['id'] ?? null, FILTER_VALIDATE_INT) > 0
                && is_string($method['nombre'] ?? null))) : [];
        if ($attempt === null || (! isset($attempt['payment']) && $attempt['cart'] !== $cart)) {
            $attempt = [
                'key' => (string) Str::uuid(),
                'state' => 'draft',
                'cart' => $cart,
            ];
            $request->session()->put($this->attemptKey($request), $attempt);
        }

        $retry = isset($attempt['payment']);
        try {
            $products = collect($this->catalog->products())->keyBy('id');
        } catch (ConnectionException|RequestException|UnexpectedValueException) {
            $products = collect();
        }

        $items = [];
        $total = $discountTotal = 0;
        $available = true;
        foreach ($attempt['cart'] as $id => $quantity) {
            $product = $products->get($id);
            $price = $this->hundredths($product['precio'] ?? null);
            $percent = $this->hundredths($product['descuento'] ?? null);
            $valid = $product !== null && ($product['estado'] ?? true)
                && $quantity <= (int) $product['existencia'] && $price !== null
                && $percent !== null && $percent <= 10000;
            $subtotal = null;
            if ($valid) {
                $unitDiscount = intdiv($price * $percent + 5000, 10000);
                $net = $price - $unitDiscount;
                $limit = 9999999999;
                $valid = ($net === 0 || $quantity <= intdiv($limit - $total, $net))
                    && ($unitDiscount === 0 || $quantity <= intdiv($limit - $discountTotal, $unitDiscount));
                if ($valid) {
                    $saving = $unitDiscount * $quantity;
                    $subtotal = $net * $quantity;
                    $total += $subtotal;
                    $discountTotal += $saving;
                }
            }

            $available = $available && $valid;
            $items[] = compact('id', 'quantity', 'product', 'price', 'percent', 'subtotal', 'valid');
        }

        $cartChanged = $retry && $attempt['cart'] !== $cart;

        return view('cliente.pedidos.confirmar', compact('attempt', 'retry', 'cartChanged', 'items', 'methods', 'available', 'total', 'discountTotal'));
    }

    public function store(Request $request): RedirectResponse
    {
        $attempt = $this->attempt($request);
        $key = strtolower($request->validate(['intento' => ['required', 'uuid']])['intento']);
        $cart = $this->cart($request);
        if ($attempt === null || $key !== $attempt['key']) {
            return to_route('cliente.orders.index')->with('error', 'Esta confirmación ya no está disponible. Revisa tus pedidos o vuelve al carrito.');
        }
        if ($attempt['state'] === 'confirmed') {
            return $this->finish($request, $attempt);
        }
        if ($attempt['state'] === 'conflict') {
            return to_route('cliente.orders.confirm')->with('error', 'La clave ya corresponde a otro contenido. Consulta Mis pedidos antes de continuar.');
        }
        if (! isset($attempt['payment'])) {
            if ($cart === [] || $attempt['cart'] !== $cart) {
                return to_route('cliente.orders.confirm')->with('error', 'El carrito cambió. Revisa los productos antes de confirmar.');
            }

            $payment = $request->validate(['metodo_pago_id' => ['required', 'integer', 'min:1']])['metodo_pago_id'];
            $attempt['payment'] = (int) $payment;
            $attempt['state'] = 'pending';
        }
        $this->persist($request, $attempt);

        $products = [];
        foreach ($attempt['cart'] as $id => $quantity) {
            $products[] = ['producto_id' => (int) $id, 'cantidad' => $quantity];
        }
        $response = $this->api->createOrder($this->sessions->token($request), [
            'metodo_pago_id' => $attempt['payment'],
            'productos' => $products,
        ], $attempt['key']);
        if ($denied = $this->denied($request, $response)) {
            return $denied;
        }

        $order = $response->json('data');
        if (in_array($response->status(), [200, 201], true) && $this->matchesAttempt($request, $order, $attempt)) {
            $attempt['state'] = 'confirmed';
            $attempt['order_id'] = $order['id'];
            $this->persist($request, $attempt);

            return $this->finish($request, $attempt);
        }

        $code = $response->json('code');
        if ($response->conflict() && $code === 'idempotency_conflict') {
            $attempt['state'] = 'conflict';
            $this->persist($request, $attempt);

            return to_route('cliente.orders.confirm')->with('error', 'La clave ya corresponde a otro contenido. Consulta Mis pedidos antes de continuar.');
        }
        if ($response->unprocessableEntity() || ($response->conflict() && in_array($code, ['insufficient_stock', 'invalid_product_price'], true))) {
            $request->session()->forget($this->attemptKey($request));

            return to_route('cliente.orders.confirm')
                ->withErrors($this->validationErrors($response))
                ->withInput(['metodo_pago_id' => $attempt['payment']])
                ->with('error', $response->unprocessableEntity() ? 'Revisa los campos indicados.'
                    : $this->message($response, 'No fue posible confirmar el pedido. Revisa el carrito y el método de pago.'));
        }

        return to_route('cliente.orders.confirm')->with('error', 'No se pudo confirmar la respuesta de la API. Tu carrito se conserva. Reintenta la misma compra.');
    }

    public function index(Request $request): View|RedirectResponse
    {
        $page = max(1, $request->integer('page', 1));
        $paymentsOnly = $request->boolean('pagos');
        $response = $this->api->orders($this->sessions->token($request), $page, $paymentsOnly);
        if ($denied = $this->denied($request, $response)) {
            return $denied;
        }

        $orders = $response->successful() ? $response->json('data') : null;
        if (! is_array($orders) || ! array_is_list($orders) || Validator::make(['orders' => $orders], [
            'orders.*.id' => ['required', 'integer', 'min:1'],
            'orders.*.fecha' => ['required', 'date_format:Y-m-d'],
            'orders.*.total' => ['required', 'numeric', 'min:0'],
        ])->fails()) {
            $orders = null;
        }
        $lastPage = $response->successful() ? max(1, (int) $response->json('last_page')) : 1;

        return view('cliente.pedidos.index', compact('orders', 'page', 'lastPage', 'paymentsOnly'));
    }

    public function show(Request $request, string $id): View|RedirectResponse
    {
        $id = $this->canonicalId($id);
        $response = $this->api->order($this->sessions->token($request), $id);
        if ($denied = $this->denied($request, $response)) {
            return $denied;
        }
        abort_if($response->notFound(), 404);

        $order = $response->successful() ? $response->json('data') : null;
        if (! $this->validOrder($request, $order) || (string) $order['id'] !== $id
            || ! is_bool($order['puede_cancelarse'] ?? null)) {
            return to_route('cliente.orders.index')->with('error', 'No fue posible consultar el pedido.');
        }

        return view('cliente.pedidos.show', compact('order'));
    }

    public function cancel(Request $request, string $id): RedirectResponse
    {
        $id = $this->canonicalId($id);
        $response = $this->api->cancelOrder($this->sessions->token($request), $id);
        if ($denied = $this->denied($request, $response)) {
            return $denied;
        }
        abort_if($response->notFound(), 404);

        if ($response->successful() && (string) $response->json('data.id') === $id
            && $response->json('data.estado_pedido') === 'cancelado') {
            return to_route('cliente.orders.show', $id)->with('success', 'El pedido se canceló.');
        }

        return to_route('cliente.orders.show', $id)->with('error', $this->message($response, 'No fue posible confirmar la cancelación.'));
    }

    private function cart(Request $request): array
    {
        $cart = $request->session()->get('cart', []);
        ksort($cart, SORT_NUMERIC);

        return $cart;
    }

    private function attemptKey(Request $request): string
    {
        $identity = $request->session()->get('api_customer_profile.id') ?? $this->sessions->token($request);

        return self::ATTEMPT.'.'.hash('sha256', (string) $identity);
    }

    private function attempt(Request $request): ?array
    {
        return $request->session()->get($this->attemptKey($request));
    }

    private function persist(Request $request, array $attempt): void
    {
        $request->session()->put($this->attemptKey($request), $attempt);
        $request->session()->save();
        $stored = clone $request->session();
        $stored->flush();
        $stored->start();
        abort_unless($stored->get($this->attemptKey($request)) === $attempt, 503,
            'No fue posible guardar el intento de compra.');
    }

    private function finish(Request $request, array $attempt): RedirectResponse
    {
        $sameCart = $this->cart($request) === $attempt['cart'];
        if ($sameCart) {
            $request->session()->forget('cart');
        }
        $request->session()->forget($this->attemptKey($request));

        return to_route('cliente.orders.show', $attempt['order_id'])->with('success', $sameCart
            ? 'Tu pedido quedó registrado.'
            : 'Tu pedido quedó registrado. Conservamos el carrito que modificaste. Revisa sus cantidades antes de volver a comprar.');
    }

    private function canonicalId(string $id): string
    {
        $id = ltrim($id, '0');
        abort_if($id === '' || strlen($id) > 20, 404);

        return $id;
    }

    private function denied(Request $request, Response $response): ?RedirectResponse
    {
        if ($response->unauthorized()) {
            return $this->sessions->expired($request);
        }

        return $response->forbidden()
            ? to_route('cart.index')->with('error', 'Tu cuenta no tiene permiso para esta operación.')
            : null;
    }

    private function validOrder(Request $request, mixed $order): bool
    {
        $owner = $request->session()->get('api_customer_profile.id');

        return is_array($order) && ($owner === null || (string) ($order['cliente_id'] ?? '') === (string) $owner)
            && Validator::make($order, [
                'id' => ['required', 'integer', 'min:1'],
                'cliente_id' => ['required', 'integer', 'min:1'],
                'metodo_pago_id' => ['required', 'integer', 'min:1'],
                'metodo_pago.id' => ['required', 'integer', 'same:metodo_pago_id'],
                'metodo_pago.nombre' => ['required', 'string'],
                'fecha' => ['required', 'date_format:Y-m-d'],
                'estado_pedido' => ['nullable', 'in:confirmado,cancelado'],
                'total' => ['required', 'numeric', 'min:0'],
                'descuento' => ['required', 'numeric', 'min:0'],
                'productos_pedido' => ['present', 'array', 'list'],
                'productos_pedido.*.producto_id' => ['required', 'integer', 'min:1'],
                'productos_pedido.*.cantidad' => ['required', 'integer', 'min:1'],
                'productos_pedido.*.precio' => ['required', 'numeric', 'min:0'],
                'productos_pedido.*.descuento' => ['required', 'numeric', 'min:0'],
            ])->passes();
    }

    private function matchesAttempt(Request $request, mixed $order, array $attempt): bool
    {
        if (! $this->validOrder($request, $order) || ! in_array($order['estado_pedido'] ?? null, ['confirmado', 'cancelado'], true)
            || (int) $order['metodo_pago_id'] !== $attempt['payment']) {
            return false;
        }

        $cart = [];
        foreach ($order['productos_pedido'] as $line) {
            $id = (int) $line['producto_id'];
            if (isset($cart[$id])) {
                return false;
            }
            $cart[$id] = (int) $line['cantidad'];
        }
        ksort($cart, SORT_NUMERIC);

        return $cart === $attempt['cart'];
    }

    private function validationErrors(Response $response): array
    {
        $errors = $response->unprocessableEntity() ? $response->json('errors') : null;

        if (! is_array($errors)) {
            return [];
        }

        return array_map(fn (array $messages) => array_values(array_filter($messages, 'is_string')),
            array_filter($errors, 'is_array'));
    }

    private function message(Response $response, string $fallback): string
    {
        $message = $response->json('message');

        return in_array($response->status(), [409, 422], true) && is_string($message) && $message !== ''
            ? $message : $fallback;
    }

    private function hundredths(mixed $value): ?int
    {
        if (! is_numeric($value) || ! preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', (string) $value)) {
            return null;
        }

        return (int) str_replace('.', '', number_format((float) $value, 2, '.', ''));
    }
}
