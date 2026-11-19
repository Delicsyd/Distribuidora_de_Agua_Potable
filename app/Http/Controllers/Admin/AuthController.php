<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Administrador;
use App\Services\AdminAccessService;
use App\Services\AdminSessionService;
use App\Services\ApiAdminService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function __construct(
        private AdminAccessService $adminAccess,
        private AdminSessionService $adminSession,
        private ApiAdminService $api
    ) {
    }

    public function login()
    {
        return view('admin.auth.login');
    }

    public function autenticar(Request $request)
    {
        $credenciales = $request->validate([
            'usuario' => 'required|string',
            'contraseña' => 'required|string',
        ]);

        $respuesta = $this->api->login($credenciales);

        if ($respuesta->unauthorized() || $respuesta->status() === 403) {
            return back()->withErrors([
                'usuario' => 'Usuario o contraseña incorrectos.',
            ])->withInput($request->only('usuario'));
        }

        if ($respuesta->serverError() || $respuesta->status() === 503) {
            return back()->withErrors([
                'usuario' => 'La API administrativa no está disponible. Inténtalo de nuevo más tarde.',
            ])->withInput($request->only('usuario'));
        }

        if (! $respuesta->successful()) {
            return back()->withErrors([
                'usuario' => 'No fue posible iniciar sesión con la API administrativa.',
            ])->withInput($request->only('usuario'));
        }

        $token = $respuesta->json('token');
        $administratorId = filter_var(
            $respuesta->json('administrador.id'),
            FILTER_VALIDATE_INT
        );

        if (!is_string($token) || trim($token) === '' || $administratorId === false || $administratorId < 1) {
            if (is_string($token) && trim($token) !== '') {
                $this->api->logout($token);
            }

            return back()->withErrors([
                'usuario' => 'La API administrativa devolvió una respuesta de autenticación no válida.',
            ])->withInput($request->only('usuario'));
        }

        $administrador = Administrador::with('rol')->find($administratorId);
        if (! $this->adminAccess->canAccess($administrador)) {
            $this->api->logout($token);

            return back()->withErrors([
                'usuario' => 'La cuenta no tiene permisos de administrador activos.',
            ])->withInput($request->only('usuario'));
        }

        Auth::guard('admin')->login($administrador);
        $request->session()->regenerate();
        $request->session()->put('api_admin_token', $token);

        return redirect()->route('admin.inicio');
    }

    public function logout(Request $request)
    {
        $this->adminSession->logout($request);

        return redirect()->route('admin.login');
    }
}