<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use LogicException;

class ApiAdminService
{
    public function login(array $credenciales): Response
    {
        $url = rtrim((string) config('services.api_admin.url'), '/') . '/login';

        return $this->solicitar(
            fn () => Http::acceptJson()
            ->async(false)
            ->connectTimeout(3)
            ->timeout(10)
            ->post($url, $credenciales),
            false
        );
    }

    public function me(): Response
    {
        $url = rtrim((string) config('services.api_admin.url'), '/') . '/me';

        return $this->solicitar(fn () => $this->cliente()->get($url));
    }

    public function logout(?string $token = null): Response
    {
        $url = rtrim((string) config('services.api_admin.url'), '/') . '/logout';

        return $this->solicitar(
            fn () => $this->cliente($token)->post($url),
            true,
            $token
        );
    }

    public function get(string $recurso, ?int $id = null): Response
    {
        $url = config('services.api_admin.url') . '/' . $recurso;

        if ($id !== null) {
            $url .= '/' . $id;
        }

        return $this->solicitar(fn () => $this->cliente()->get($url));
    }

    public function post(string $recurso, array $datos): Response
    {
        $url = config('services.api_admin.url') . '/' . $recurso;

        return $this->solicitar(fn () => $this->cliente()->post($url, $datos));
    }

    public function postConImagenes(string $recurso, array $datos): Response
    {
        $url = config('services.api_admin.url') . '/' . $recurso;

        return $this->enviarFormData($url, $datos);
    }

    public function put(string $recurso, int $id, array $datos): Response
    {
        $url = config('services.api_admin.url') . '/' . $recurso . '/' . $id;

        return $this->solicitar(fn () => $this->cliente()->put($url, $datos));
    }

    public function putConImagenes(string $recurso, int $id, array $datos): Response
    {
        $url = config('services.api_admin.url') . '/' . $recurso . '/' . $id;

        return $this->enviarFormData($url, $datos, 'PUT');
    }

    public function patch(string $recurso, int $id, array $datos): Response
    {
        $url = config('services.api_admin.url') . '/' . $recurso . '/' . $id;

        return $this->solicitar(fn () => $this->cliente()->patch($url, $datos));
    }

    public function patchConImagenes(string $recurso, int $id, array $datos): Response
    {
        $url = config('services.api_admin.url') . '/' . $recurso . '/' . $id;

        return $this->enviarFormData($url, $datos, 'PATCH');
    }

    private function enviarFormData(string $url, array $datos, ?string $metodo = null): Response
    {
        return $this->solicitar(function () use ($url, $datos, $metodo) {
            $peticion = $this->cliente();
            $campos = [];

            foreach ($datos as $campo => $valor) {
                if ($valor instanceof \Illuminate\Http\UploadedFile) {
                    if (!$valor->isValid()) {
                        throw ValidationException::withMessages([
                            $campo => 'No fue posible cargar la imagen seleccionada.',
                        ]);
                    }

                    $peticion->attach(
                        $campo,
                        $valor->get(),
                        $valor->getClientOriginalName()
                    );

                    continue;
                }

                $campos[$campo] = $valor;
            }

            if ($metodo !== null) {
                $campos['_method'] = $metodo;
            }

            return $peticion->post($url, $campos);
        });
    }

    public function delete(string $recurso, int $id): Response
    {
        $url = config('services.api_admin.url') . '/' . $recurso . '/' . $id;

        return $this->solicitar(fn () => $this->cliente()->delete($url));
    }

    private function cliente(?string $token = null): PendingRequest
    {
        $token ??= session('api_admin_token');
        if (!is_string($token) || trim($token) === '') {
            throw new LogicException('Se requiere un token administrativo para consultar la API.');
        }

        return Http::acceptJson()
            ->async(false)
            ->connectTimeout(3)
            ->timeout(10)
            ->withToken($token);
    }

    private function solicitar(
        callable $request,
        bool $requiereToken = true,
        ?string $token = null
    ): Response
    {
        $token ??= session('api_admin_token');
        if ($requiereToken && (!is_string($token) || trim($token) === '')) {
            return $this->respuestaLocal([
                'message' => 'Se requiere una sesión administrativa válida.',
            ], 401);
        }

        try {
            $response = $request();
            if (!$response instanceof Response) {
                throw new LogicException('La solicitud administrativa debe ejecutarse de forma síncrona.');
            }

            return $response;
        } catch (ConnectionException $exception) {
            report($exception);

            return $this->respuestaLocal([
                'message' => 'No fue posible conectar con la API administrativa.',
            ], 503);
        }
    }

    private function respuestaLocal(array $data, int $status): Response
    {
        return new Response(Http::psr7Response($data, $status));
    }
}
