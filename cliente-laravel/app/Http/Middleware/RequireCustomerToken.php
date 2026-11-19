<?php

namespace App\Http\Middleware;

use App\Services\CustomerSessionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireCustomerToken
{
    public function __construct(private readonly CustomerSessionService $customerSession) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->customerSession->token($request) === null) {
            return to_route('cliente.login')->with('error', 'Inicia sesión para consultar tu perfil.');
        }

        return $next($request);
    }
}
