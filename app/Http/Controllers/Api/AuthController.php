<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Administrador;
use App\Services\AdminAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function __construct(private AdminAccessService $adminAccess)
    {
    }

    public function login(Request $request)
    {
        $request->validate([
            'usuario' => 'required|string',
            'contraseña' => 'required|string',
        ]);

        $guard = Auth::guard('admin');

        $credenciales = [
            'usuario' => $request->usuario,
            'password' => $request->contraseña,
        ];

        if (! $guard->validate($credenciales)) {
            return response()->json([
                'message' => 'Usuario o contraseña incorrectos.',
            ], 401);
        }

        $administrador = Administrador::with('rol')
            ->where('usuario', $request->usuario)
            ->first();

        if (! $this->adminAccess->canAccess($administrador)) {
            return response()->json([
                'message' => 'Usuario o contraseña incorrectos.',
            ], 401);
        }

        $token = $administrador->createToken(
            'token-administrador',
            ['admin']
        )->plainTextToken;

        return response()->json([
            'message' => 'Inicio de sesión exitoso.',
            'administrador' => $administrador,
            'token' => $token
        ], 200);
    }

    public function logout(Request $request)
    {
        $accessToken = $request->user()->currentAccessToken();
        if ($accessToken !== null) {
            $accessToken->delete();
        }

        return response()->json([
            'message' => 'Sesión cerrada correctamente.'
        ], 200);
    }

    public function me(Request $request)
    {
        return response()->json([
            'administrador' => $request->user()
        ], 200);
    }
}
