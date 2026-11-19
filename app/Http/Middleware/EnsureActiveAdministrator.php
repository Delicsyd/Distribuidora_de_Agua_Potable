<?php

namespace App\Http\Middleware;

use App\Services\AdminAccessService;
use App\Services\AdminSessionService;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAdministrator
{
    public function __construct(
        private AdminAccessService $adminAccess,
        private AdminSessionService $adminSession
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($this->adminAccess->canAccess($user)) {
            return $next($request);
        }

        $accessToken = $user?->currentAccessToken();
        $tokenAuthentication = $accessToken instanceof PersonalAccessToken;

        if ($tokenAuthentication) {
            $accessToken->delete();
        }

        if ($request->expectsJson()) {
            if (!$tokenAuthentication) {
                $this->adminSession->logout($request);
            }

            return response()->json([
                'message' => 'Se requiere una cuenta de administrador activa.',
            ], 403);
        }

        $this->adminSession->logout($request);

        $loginRoute = $request->is('admin', 'admin/*')
            ? 'admin.login'
            : 'login';

        return redirect()->route($loginRoute)->withErrors([
            'usuario' => 'La cuenta no tiene permisos de administrador activos.',
        ]);
    }
}
