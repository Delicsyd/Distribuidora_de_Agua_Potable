<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class PayPalService
{
    private const HOST = 'https://api-m.sandbox.paypal.com';

    public static function approvalUrl(mixed $url): bool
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

    public function create(string $token, array $data, string $key): array
    {
        return $this->decode($this->http()->withToken($token)
            ->withHeaders(['PayPal-Request-Id' => $key, 'Prefer' => 'return=representation'])
            ->post('/v2/checkout/orders', $data));
    }

    public function order(string $token, string $id): array
    {
        return $this->decode($this->http()->withToken($token)->get('/v2/checkout/orders/'.rawurlencode($id)));
    }

    public function capture(string $token, string $id, string $key): array
    {
        return $this->decode($this->http()->withToken($token)
            ->withHeaders(['PayPal-Request-Id' => $key, 'Prefer' => 'return=representation'])
            ->withBody('{}', 'application/json')
            ->post('/v2/checkout/orders/'.rawurlencode($id).'/capture'));
    }

    public function token(): string
    {
        $this->requireConfiguration();
        $id = config('services.paypal.client_id');
        $secret = config('services.paypal.client_secret');

        $data = $this->decode($this->http()->asForm()->withBasicAuth($id, $secret)
            ->post('/v1/oauth2/token', ['grant_type' => 'client_credentials']));
        $token = $data['access_token'] ?? null;
        abort_unless(is_string($token) && $token !== '', 502, 'No fue posible autenticar con PayPal Sandbox.');

        return $token;
    }

    public function requireConfiguration(): void
    {
        abort_unless(config('services.paypal.mode') === 'sandbox'
            && filled(config('services.paypal.client_id')) && filled(config('services.paypal.client_secret')),
            503, 'Configura las credenciales de PayPal Sandbox en la API.');
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(self::HOST)->acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(8);
    }

    private function decode(Response $response): array
    {
        $data = $response->json();
        abort_unless($response->successful() && is_array($data), 502,
            'PayPal Sandbox no confirmó la operación. Consulta el estado antes de reintentar.');

        return $data;
    }
}
