<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class ApiCustomerService
{
    public function register(array $data): Response
    {
        return $this->send('POST', 'registro', data: $data);
    }

    public function login(array $data): Response
    {
        return $this->send('POST', 'login', data: $data);
    }

    public function profile(string $token): Response
    {
        return $this->send('GET', 'perfil', $token);
    }

    public function updateProfile(string $token, array $data): Response
    {
        return $this->send('PATCH', 'perfil', $token, $data);
    }

    public function updateImage(string $token, UploadedFile $image): Response
    {
        return $this->send('POST', 'perfil/imagen', $token, image: $image);
    }

    public function updatePassword(string $token, array $data): Response
    {
        return $this->send('PUT', 'perfil/contrasena', $token, $data);
    }

    public function logout(string $token): Response
    {
        return $this->send('POST', 'logout', $token);
    }

    public function paymentMethods(string $token): Response
    {
        return $this->send('GET', 'metodos-pago', $token);
    }

    public function orders(string $token, int $page, bool $withPayment = false): Response
    {
        return $this->send('GET', 'pedidos?page='.$page.($withPayment ? '&con_pago=1' : ''), $token);
    }

    public function startPayment(string $token, string $id): Response
    {
        return $this->send('POST', 'pedidos/'.$id.'/pago/paypal', $token, timeout: 25);
    }

    public function capturePayment(string $token, string $id): Response
    {
        return $this->send('POST', 'pedidos/'.$id.'/pago/paypal/capturar', $token, timeout: 35);
    }

    public function payment(string $token, string $id): Response
    {
        return $this->send('GET', 'pedidos/'.$id.'/pago', $token);
    }

    public function order(string $token, string $id): Response
    {
        return $this->send('GET', 'pedidos/'.$id, $token);
    }

    public function createOrder(string $token, array $data, string $key): Response
    {
        return $this->send('POST', 'pedidos', $token, $data, headers: ['Idempotency-Key' => $key]);
    }

    public function cancelOrder(string $token, string $id): Response
    {
        return $this->send('POST', 'pedidos/'.$id.'/cancelacion', $token);
    }

    private function send(
        string $method,
        string $path,
        ?string $token = null,
        array $data = [],
        ?UploadedFile $image = null,
        array $headers = [],
        ?int $timeout = null,
    ): Response {
        $baseUrl = config('services.api.customer_base_url') ?: config('services.api.base_url');
        $client = Http::acceptJson()
            ->withHeaders($headers)
            ->baseUrl(rtrim((string) $baseUrl, '/').'/clientes')
            ->withoutRedirecting()
            ->connectTimeout(3)
            ->timeout($timeout ?? ($image === null ? 10 : 30));

        if ($token !== null) {
            $client->withToken($token);
        }

        try {
            if ($image !== null) {
                return $client->attach('imagen', $image->get(), $image->getClientOriginalName())->post($path);
            }

            return $client->send($method, $path, $data === [] ? [] : ['json' => $data]);
        } catch (ConnectionException) {
            return new Response(Http::psr7Response([], 503));
        }
    }
}
