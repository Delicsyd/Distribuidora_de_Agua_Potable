<?php

namespace App\Services;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminSessionService
{
    public function start(Request $request, string $token, array $administrator): void
    {
        $request->session()->regenerate();
        $request->session()->put('api_admin_token', $token);
        $request->session()->put('api_admin_name', $administrator['nombres'] ?? $administrator['usuario'] ?? '');
    }

    public function clear(Request $request): void
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    public function expired(Request $request): RedirectResponse
    {
        $this->clear($request);

        return redirect()->route('admin.login')->with('error', 'La sesión administrativa terminó. Ingresa nuevamente.');
    }
}
