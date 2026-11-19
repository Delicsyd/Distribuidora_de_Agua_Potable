<?php

namespace App\Services;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class CustomerSessionService
{
    public function token(Request $request): ?string
    {
        $token = $request->session()->get('api_customer_token');

        return is_string($token) && $token !== '' ? $token : null;
    }

    public function start(Request $request, string $token, array $customer): void
    {
        $request->session()->regenerate(true);
        $request->session()->put('api_customer_token', $token);
        $this->updateProfile($request, $customer);
    }

    public function updateProfile(Request $request, array $customer): array
    {
        $customer = Arr::only($customer, ['id', 'nombres', 'apellidos', 'correo', 'telefono', 'imagen']);
        $request->session()->put('api_customer_profile', $customer);

        return $customer;
    }

    public function clear(Request $request): void
    {
        $request->session()->forget(['api_customer_token', 'api_customer_profile']);
        $request->session()->regenerate(true);
    }

    public function expired(Request $request): RedirectResponse
    {
        $this->clear($request);

        return to_route('cliente.login')->with('error', 'La sesión de cliente terminó. Ingresa nuevamente.');
    }
}
