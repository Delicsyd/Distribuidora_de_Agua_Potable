<?php

namespace App\Http\Controllers;

use App\Services\ApiCustomerService;
use App\Services\CustomerSessionService;
use Illuminate\Http\Client\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerPaymentController extends Controller
{
    public function __construct(
        private readonly ApiCustomerService $api,
        private readonly CustomerSessionService $session,
    ) {}

    public function show(Request $request, string $id): View|RedirectResponse
    {
        return $this->page($request, $this->id($id));
    }

    public function returned(Request $request, string $id): View|RedirectResponse
    {
        return $this->page($request, $this->id($id), true);
    }

    public function left(Request $request, string $id): RedirectResponse
    {
        return to_route('cliente.payments.show', $this->id($id))
            ->with('status', 'Saliste de PayPal. Consulta el estado del pago antes de volver a intentarlo.');
    }

    public function start(Request $request, string $id): RedirectResponse
    {
        $id = $this->id($id);
        $response = $this->api->startPayment($this->session->token($request), $id);
        if ($response->unauthorized()) {
            return $this->session->expired($request);
        }
        abort_if($response->notFound(), 404);
        $url = $response->json('data.url_aprobacion');
        if ($response->successful() && $this->isSandboxUrl($url)) {
            return redirect()->away($url);
        }

        return to_route('cliente.payments.show', $id)->with('error', $this->message($response,
            'No se pudo abrir PayPal. Si ya aprobaste el pago, verifica el resultado.'));
    }

    public function capture(Request $request, string $id): RedirectResponse
    {
        $id = $this->id($id);
        $response = $this->api->capturePayment($this->session->token($request), $id);
        if ($response->unauthorized()) {
            return $this->session->expired($request);
        }
        abort_if($response->notFound(), 404);
        $target = to_route('cliente.payments.show', $id);
        if (! $response->successful() || (string) $response->json('data.pedido_id') !== $id) {
            return $target->with('error', $this->message($response, 'No se pudo verificar el pago. Consulta su estado antes de reintentar.'));
        }

        return match ($response->json('data.estado')) {
            'completado' => filled($response->json('data.transaccion'))
                ? $target->with('success', 'Pago completado correctamente.')
                : $target->with('error', 'La API no devolvió el comprobante del pago.'),
            'rechazado' => $target->with('error', 'PayPal rechazó el pago.'),
            'cancelado' => $target->with('status', 'La operación de PayPal se canceló.'),
            default => $target->with('status', 'El pago sigue pendiente. Puedes verificar de nuevo su estado.'),
        };
    }

    private function page(Request $request, string $id, bool $returned = false): View|RedirectResponse
    {
        $token = $this->session->token($request);
        $response = $this->api->order($token, $id);
        if ($response->unauthorized()) {
            return $this->session->expired($request);
        }
        abort_if($response->notFound(), 404);
        $order = $response->json('data');
        if (! $response->successful() || ! is_array($order) || (string) ($order['id'] ?? '') !== $id) {
            return to_route('cliente.orders.index')->with('error', 'No fue posible consultar el pedido.');
        }

        $response = $this->api->payment($token, $id);
        if ($response->unauthorized()) {
            return $this->session->expired($request);
        }
        abort_if($response->notFound(), 404);
        $payment = $response->json('data');
        if (! $response->successful() || ($payment !== null && (! is_array($payment)
            || (string) ($payment['pedido_id'] ?? '') !== $id))) {
            return to_route('cliente.orders.show', $id)->with('error', 'No fue posible consultar el estado del pago.');
        }

        $state = $payment['estado'] ?? null;
        $confirmed = ($order['estado_pedido'] ?? null) === 'confirmado';
        $canStart = $confirmed && (float) ($order['total'] ?? 0) > 0
            && ($payment === null || in_array($state, ['pendiente', 'error'], true));
        $canCapture = $confirmed && filled($payment['orden_paypal'] ?? null)
            && in_array($state, ['pendiente', 'capturando'], true);
        $approvalId = $request->query('token');
        $autoCapture = $returned && $canCapture && is_string($approvalId)
            && $approvalId === $payment['orden_paypal'];

        return view('cliente.pedidos.pago', compact('id', 'order', 'payment', 'canStart', 'canCapture', 'autoCapture'))
            ->with('returnMismatch', $returned && $canCapture && ! $autoCapture);
    }

    private function id(string $id): string
    {
        $id = ltrim($id, '0');
        abort_if($id === '' || strlen($id) > 20, 404);

        return $id;
    }

    private function isSandboxUrl(mixed $url): bool
    {
        if (! is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $parts = parse_url($url);

        return ($parts['scheme'] ?? '') === 'https'
            && in_array(strtolower($parts['host'] ?? ''), ['www.sandbox.paypal.com', 'sandbox.paypal.com'], true)
            && ! isset($parts['user']) && ! isset($parts['pass'])
            && ($parts['port'] ?? 443) === 443;
    }

    private function message(Response $response, string $fallback): string
    {
        $message = $response->json('message');

        return in_array($response->status(), [409, 502, 503], true) && is_string($message) && $message !== ''
            ? $message : $fallback;
    }
}
