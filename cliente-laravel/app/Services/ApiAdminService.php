<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class ApiAdminService
{
    public function login(string $usuario, string $password): Response
    {
        return $this->send('POST', 'login', [
            'usuario' => $usuario,
            'contraseña' => $password,
        ], false);
    }

    public function me(): Response
    {
        return $this->send('GET', 'me');
    }

    public function logout(): Response
    {
        return $this->send('POST', 'logout');
    }

    public function resource(string $method, string $resource, ?int $id = null, array $data = []): Response
    {
        $path = $id === null ? $resource : "{$resource}/{$id}";

        return $this->send($method, $path, $data);
    }

    private function send(string $method, string $path, array $data = [], bool $protected = true): Response
    {
        $baseUrl = config('services.api.admin_base_url') ?: config('services.api.base_url');
        $client = Http::acceptJson()
            ->baseUrl(rtrim((string) $baseUrl, '/'))
            ->withoutRedirecting()
            ->connectTimeout(3)
            ->timeout(10);

        if ($protected) {
            $token = session('api_admin_token');

            if (! is_string($token) || $token === '') {
                return new Response(Http::psr7Response([], 401));
            }

            $client->withToken($token);
        }

        $files = array_filter($data, fn (mixed $value) => $value instanceof UploadedFile);

        try {
            if ($files !== []) {
                foreach ($files as $field => $file) {
                    $client->attach($field, $file->get(), $file->getClientOriginalName());
                    unset($data[$field]);
                }

                if ($method !== 'POST') {
                    $data['_method'] = $method;
                }

                // PHP parses uploaded files on POST; Laravel applies the method override.
                return $client->post($path, $data);
            }

            return $client->send($method, $path, $data === [] ? [] : ['json' => $data]);
        } catch (ConnectionException) {
            return new Response(Http::psr7Response([], 503));
        }
    }
}
