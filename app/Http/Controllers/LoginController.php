<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    public function mostrarLogin()
    {
        return redirect()->route('admin.login');
    }

    public function login(Request $request)
    {
        return app(AdminAuthController::class)->autenticar($request);
    }

    public function logout(Request $request)
    {
        return app(AdminAuthController::class)->logout($request);
    }
}
