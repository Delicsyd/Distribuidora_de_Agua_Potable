<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminSessionService;
use App\Services\ApiAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private ApiAdminService $api, private AdminSessionService $adminSession)
    {
    }

    public function login(): View|RedirectResponse
    {
        if (session()->has('api_admin_token')) {
            return redirect()->route('admin.inicio');
        }

        return view('admin.auth.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        if ($request->session()->has('api_admin_token')) {
            return redirect()->route('admin.inicio');
        }

        $credentials = $request->validate([
            'usuario' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $response = $this->api->login($credentials['usuario'], $credentials['password']);
        $token = $response->json('token');
        $administrator = $response->json('administrador');

        if (! $response->successful() || ! is_string($token) || $token === '' || ! is_array($administrator)) {
            $message = match ($response->status()) {
                401, 403, 422 => 'Usuario o contraseña incorrectos.',
                429 => 'Se alcanzó el límite de intentos. Vuelve a intentarlo en un momento.',
                default => 'No fue posible iniciar sesión con la API administrativa.',
            };

            return back()->withErrors(['usuario' => $message])->withInput($request->only('usuario'));
        }

        $this->adminSession->start($request, $token, $administrator);

        return redirect()->route('admin.inicio')->with('success', 'Sesión iniciada. La API emitió el token de acceso.');
    }

    public function logout(Request $request): RedirectResponse
    {
        try {
            $this->api->logout();
        } finally {
            $this->adminSession->clear($request);
        }

        return redirect()->route('admin.login')->with('success', 'Sesión cerrada.');
    }
}
