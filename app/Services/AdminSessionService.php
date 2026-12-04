<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminSessionService
{
    public function __construct(private ApiAdminService $api)
    {
    }

    public function logout(Request $request): void
    {
        try {
            $this->api->logout();
        } finally {
            Auth::guard('admin')->logout();
            $request->session()->forget(['api_admin_token', 'api_admin_token_id', 'api_admin_user']);
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }
}
