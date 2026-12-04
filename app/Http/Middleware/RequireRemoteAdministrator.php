<?php
namespace App\Http\Middleware;
use App\Services\ApiAdminService;
use App\Services\AdminSessionService;
use Closure;
use Illuminate\Http\Request;
class RequireRemoteAdministrator
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->session()->has('api_admin_token')) return redirect()->route('admin.login');
        $response = app(ApiAdminService::class)->me();
        if (in_array($response->status(), [401, 403], true)) {
            app(AdminSessionService::class)->logout($request);
            return redirect()->route('admin.login')->withErrors(['usuario' => 'La sesi?n ha expirado.']);
        }
        if (! $response->successful()) return response('La API administrativa no est? disponible.', 503);
        return $next($request);
    }
}
