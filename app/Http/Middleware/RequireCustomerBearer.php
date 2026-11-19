<?php

namespace App\Http\Middleware;

use App\Models\Cliente;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class RequireCustomerBearer
{
    public function handle(Request $request, Closure $next): Response
    {
        $customer = $request->user();
        $token = $customer instanceof Cliente ? $customer->currentAccessToken() : null;

        if (! $request->bearerToken() || ! $token instanceof PersonalAccessToken || ! $token->can('customer')) {
            return response()->json(['message' => 'Se requiere un token de cliente.'], 401);
        }

        if (! $customer->estado) {
            $token->delete();

            return response()->json(['message' => 'La cuenta de cliente está inactiva.'], 403);
        }

        return $next($request);
    }
}
