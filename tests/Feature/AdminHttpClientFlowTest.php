<?php

namespace Tests\Feature;

use App\Models\Administrador;
use App\Models\Rol;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminHttpClientFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_login_returns_a_synchronous_http_response_and_posts_credentials(): void
    {
        $apiUrl = rtrim((string) config('services.api_admin.url'), '/');
        Http::fake([
            $apiUrl . '/login' => Http::response(['token' => 'api-issued-token']),
        ]);

        $response = app(\App\Services\ApiAdminService::class)->login([
            'usuario' => 'test-admin',
            'contraseña' => 'test-password',
        ]);

        $this->assertInstanceOf(Response::class, $response);
        $this->assertSame(200, $response->status());
        Http::assertSent(fn (ClientRequest $request) =>
            $request->method() === 'POST'
            && $request->url() === $apiUrl . '/login'
            && $request->data() === [
                'usuario' => 'test-admin',
                'contraseña' => 'test-password',
            ]
            && !$request->hasHeader('Authorization')
        );
    }

    public function test_missing_token_and_connection_failures_return_http_responses(): void
    {
        $apiUrl = rtrim((string) config('services.api_admin.url'), '/');

        $unauthorized = app(\App\Services\ApiAdminService::class)->get('productos');
        $this->assertInstanceOf(Response::class, $unauthorized);
        $this->assertSame(401, $unauthorized->status());

        Http::fake([
            $apiUrl . '/login' => Http::failedConnection('Connection failed.'),
        ]);

        $unavailable = app(\App\Services\ApiAdminService::class)->login([
            'usuario' => 'test-admin',
            'contraseña' => 'test-password',
        ]);

        $this->assertInstanceOf(Response::class, $unavailable);
        $this->assertSame(503, $unavailable->status());
    }

    public function test_panel_login_uses_api_token_for_following_admin_requests(): void
    {
        $admin = $this->createAdministrator();
        $apiUrl = rtrim((string) config('services.api_admin.url'), '/');
        Http::fake([
            $apiUrl . '/login' => Http::response([
                'administrador' => ['id' => $admin->id],
                'token' => 'api-issued-token',
            ]),
            $apiUrl . '/proveedores' => Http::response(['data' => []]),
        ]);

        $this->post('/admin/login', [
            'usuario' => $admin->usuario,
            'contraseña' => 'Secreta123',
        ])->assertRedirect(route('admin.inicio'));

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertSame('api-issued-token', session('api_admin_token'));
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->get('/admin/proveedores')->assertOk();

        Http::assertSent(fn (ClientRequest $request) =>
            $request->url() === $apiUrl . '/login'
            && $request->method() === 'POST'
            && $request->data() === [
                'usuario' => $admin->usuario,
                'contraseña' => 'Secreta123',
            ]
            && !$request->hasHeader('Authorization')
        );
        Http::assertSent(fn (ClientRequest $request) =>
            $request->url() === $apiUrl . '/proveedores'
            && $request->method() === 'GET'
            && $request->hasHeader('Authorization', 'Bearer api-issued-token')
        );
    }

    public function test_failed_or_unavailable_api_login_never_authenticates_the_panel(): void
    {
        $admin = $this->createAdministrator();
        $apiUrl = rtrim((string) config('services.api_admin.url'), '/');

        Http::fake([
            $apiUrl . '/login' => Http::response(['message' => 'Unauthorized'], 401),
        ]);

        $this->from('/admin/login')
            ->post('/admin/login', [
                'usuario' => $admin->usuario,
                'contraseña' => 'Incorrecta123',
            ])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('usuario');

        $this->assertGuest('admin');
        $this->assertFalse(session()->has('api_admin_token'));
        $this->assertDatabaseCount('personal_access_tokens', 0);

        Http::fake([
            $apiUrl . '/login' => Http::response(['message' => 'Unavailable'], 503),
        ]);

        $this->from('/admin/login')
            ->post('/admin/login', [
                'usuario' => $admin->usuario,
                'contraseña' => 'Secreta123',
            ])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('usuario');

        $this->assertGuest('admin');
        $this->assertFalse(session()->has('api_admin_token'));
    }

    public function test_all_admin_http_methods_send_the_session_bearer_token(): void
    {
        $admin = $this->createAdministrator();
        $apiUrl = rtrim((string) config('services.api_admin.url'), '/');
        Http::fake(fn () => Http::response(['data' => []]));

        $this->actingAs($admin, 'admin')
            ->withSession(['api_admin_token' => 'session-api-token'])
            ->get('/admin/proveedores')
            ->assertOk();

        $this->post('/admin/proveedores', ['nombre' => 'Proveedor'])
            ->assertRedirect(route('admin.proveedores.index'));
        $this->put('/admin/proveedores/7', ['nombre' => 'Proveedor actualizado'])
            ->assertRedirect(route('admin.proveedores.index'));
        $this->patch('/admin/proveedores/7', ['nombre' => 'Proveedor parcial'])
            ->assertRedirect(route('admin.proveedores.index'));
        $this->delete('/admin/proveedores/7')
            ->assertRedirect(route('admin.proveedores.index'));

        foreach (['GET', 'POST', 'PUT', 'PATCH', 'DELETE'] as $method) {
            Http::assertSent(fn (ClientRequest $request) =>
                $request->method() === $method
                && str_starts_with($request->url(), $apiUrl . '/proveedores')
                && $request->hasHeader('Authorization', 'Bearer session-api-token')
            );
        }
    }

    public function test_multipart_admin_requests_keep_the_bearer_token_and_file_payload(): void
    {
        $admin = $this->createAdministrator();
        $apiUrl = rtrim((string) config('services.api_admin.url'), '/');
        Http::fake(fn () => Http::response(['data' => []]));
        $image = UploadedFile::fake()->createWithContent(
            'proveedor.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p6sAAAAASUVORK5CYII=')
        );

        $this->actingAs($admin, 'admin')
            ->withSession(['api_admin_token' => 'multipart-api-token'])
            ->post('/admin/proveedores', [
                'nombre' => 'Proveedor con imagen',
                'imagen' => $image,
            ])->assertRedirect(route('admin.proveedores.index'));

        Http::assertSent(fn (ClientRequest $request) =>
            $request->url() === $apiUrl . '/proveedores'
            && $request->isMultipart()
            && $request->hasHeader('Authorization', 'Bearer multipart-api-token')
            && str_contains($request->body(), 'name="imagen"')
        );
    }

    public function test_logout_calls_api_and_clears_the_local_session_even_when_api_fails(): void
    {
        $admin = $this->createAdministrator();
        $apiUrl = rtrim((string) config('services.api_admin.url'), '/');
        Http::fake([
            $apiUrl . '/logout' => Http::response(['message' => 'Unavailable'], 503),
        ]);

        $this->actingAs($admin, 'admin')
            ->withSession(['api_admin_token' => 'logout-api-token'])
            ->post('/admin/logout')
            ->assertRedirect(route('admin.login'));

        $this->assertGuest('admin');
        $this->assertFalse(session()->has('api_admin_token'));
        Http::assertSent(fn (ClientRequest $request) =>
            $request->url() === $apiUrl . '/logout'
            && $request->method() === 'POST'
            && $request->hasHeader('Authorization', 'Bearer logout-api-token')
        );
    }

    private function createAdministrator(): Administrador
    {
        $role = Rol::create(['nombre' => 'Administrador', 'estado' => true]);

        return Administrador::create([
            'nombres' => 'Prueba',
            'apellidos' => 'Administradora',
            'correo' => 'http-admin@example.test',
            'usuario' => 'http-admin',
            'contraseña' => Hash::make('Secreta123'),
            'url_imagen' => '',
            'rol_id' => $role->id,
            'telefono' => '5512345678',
            'direccion' => '',
            'estado' => 'activo',
        ]);
    }
}
