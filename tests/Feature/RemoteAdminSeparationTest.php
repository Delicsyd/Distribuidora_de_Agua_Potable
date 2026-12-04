<?php
namespace Tests\Feature;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class RemoteAdminSeparationTest extends TestCase
{
    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }
    public function test_login_and_dashboard_use_remote_token(): void
    {
        Http::fake([
            '*/login' => Http::response(['token' => 'demo-token', 'administrador' => ['id' => 1]], 200),
            '*/me' => Http::response(['administrador' => ['id' => 1]], 200),
        ]);
        $this->post('/admin/login', ['usuario' => 'admin', 'contraseña' => 'secret'])
            ->assertRedirect(route('admin.inicio'))->assertSessionHas('api_admin_token', 'demo-token');
        $this->get('/admin')->assertOk();
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/me') && $request->hasHeader('Authorization', 'Bearer demo-token'));
    }
    public function test_unavailable_api_does_not_grant_dashboard_access(): void
    {
        Http::fake(['*/me' => Http::response([], 503)]);
        $this->withSession(['api_admin_token' => 'demo-token'])->get('/admin')->assertStatus(503);
    }
}
