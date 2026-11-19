<?php

namespace App\Http\Middleware;

use App\Services\AdminSessionService;
use App\Services\ApiAdminService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireAdminToken
{
    public function __construct(private ApiAdminService $api, private AdminSessionService $adminSession)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('api_admin_token')) {
            return redirect()->route('admin.login');
        }

        $response = $this->api->me();

        if (in_array($response->status(), [401, 403], true)) {
            return $this->adminSession->expired($request);
        }

        if (! $response->successful() || ! is_array($response->json('administrador'))) {
            return response()->view('admin.inicio', ['apiUnavailable' => true], 503);
        }

        return $next($request);
    }
}
