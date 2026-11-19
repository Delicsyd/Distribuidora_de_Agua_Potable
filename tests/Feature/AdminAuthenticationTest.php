<?php

namespace Tests\Feature;

use App\Models\Administrador;
use App\Models\Rol;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrative_pages_and_api_resources_reject_unauthenticated_requests(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/clientes')->assertRedirect(route('admin.login'));
        $this->getJson('/api/categorias')->assertUnauthorized();
        $this->getJson('/api/categorias/1')->assertUnauthorized();
        $this->postJson('/api/categorias', ['nombre' => 'No autorizado'])
            ->assertUnauthorized();
        $this->putJson('/api/categorias/1', ['nombre' => 'No autorizado'])
            ->assertUnauthorized();
        $this->patchJson('/api/categorias/1', ['nombre' => 'No autorizado'])
            ->assertUnauthorized();
        $this->deleteJson('/api/categorias/1')->assertUnauthorized();
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_admin_dashboard_shows_csrf_protected_logout_outside_the_collapsed_menu(): void
    {
        $role = $this->createRole(true);
        $administrator = $this->createAdministrator($role, 'Activo');

        $response = $this->actingAs($administrator, 'admin')
            ->get('/admin')
            ->assertOk();

        $logoutAction = preg_quote(route('admin.logout'), '~');
        $this->assertMatchesRegularExpression(
            '~<div class="collapse navbar-collapse" id="admin-navigation">.*?</div>\s*</div>\s*'
            . '<form action="' . $logoutAction . '" method="POST"[^>]*>\s*'
            . '<input(?=[^>]*name="_token")(?=[^>]*value="[^"]+")[^>]*>\s*'
            . '<button type="submit" class="btn btn-outline-light">Cerrar sesión</button>\s*</form>~s',
            $response->getContent()
        );
    }

    public function test_inactive_administrator_cannot_login_to_the_api_or_receive_a_token(): void
    {
        $rol = $this->createRole(true);
        $administrador = $this->createAdministrator($rol, 'Inactivo');

        $this->postJson('/api/login', [
            'usuario' => $administrador->usuario,
            'contraseña' => 'Secreta123',
        ])->assertUnauthorized();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_inactive_administrator_cannot_login_to_the_web_panel(): void
    {
        $rol = $this->createRole(true);
        $administrador = $this->createAdministrator($rol, 'Inactivo');
        Http::fake([
            rtrim((string) config('services.api_admin.url'), '/') . '/login' => Http::response([
                'message' => 'Usuario o contraseña incorrectos.',
            ], 401),
        ]);

        $this->from('/admin/login')
            ->post('/admin/login', [
                'usuario' => $administrador->usuario,
                'contraseña' => 'Secreta123',
            ])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('usuario');

        $this->assertGuest('admin');
        $this->assertFalse(session()->has('api_admin_token'));
        Http::assertSent(fn ($request) =>
            $request->url() === rtrim((string) config('services.api_admin.url'), '/') . '/login'
            && $request->method() === 'POST'
        );
    }

    public function test_administrator_with_inactive_role_cannot_login_to_the_api_or_receive_a_token(): void
    {
        $rol = $this->createRole(false);
        $administrador = $this->createAdministrator($rol, 'Activo');

        $this->postJson('/api/login', [
            'usuario' => $administrador->usuario,
            'contraseña' => 'Secreta123',
        ])->assertUnauthorized();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_administrator_with_inactive_role_cannot_use_an_existing_admin_token(): void
    {
        $rol = $this->createRole(false);
        $administrador = $this->createAdministrator($rol, 'Activo');
        $token = $administrador->createToken('test-token', ['admin'])->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/categorias')
            ->assertForbidden();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_admin_api_token_without_admin_ability_is_rejected(): void
    {
        $rol = $this->createRole(true);
        $administrador = $this->createAdministrator($rol, 'Activo');
        $token = $administrador->createToken('limited-token', ['catalog:read'])->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/categorias')
            ->assertForbidden();
    }

    public function test_api_login_token_is_revoked_by_logout_and_cannot_be_reused(): void
    {
        $rol = $this->createRole(true);
        $administrador = $this->createAdministrator($rol, 'Activo');

        $login = $this->postJson('/api/login', [
            'usuario' => $administrador->usuario,
            'contraseña' => 'Secreta123',
        ])->assertOk()
            ->assertJsonStructure(['token', 'administrador' => ['id']]);

        $token = $login->json('token');
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->withToken($token)->getJson('/api/me')->assertOk();

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);

        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_invalid_bearer_token_is_rejected(): void
    {
        $this->withToken('invalid-token')
            ->getJson('/api/me')
            ->assertUnauthorized();
    }

    private function createRole(bool $active): Rol
    {
        return Rol::create([
            'nombre' => 'Administrador',
            'estado' => $active,
        ]);
    }

    private function createAdministrator(Rol $rol, string $state): Administrador
    {
        return Administrador::create([
            'nombres' => 'Prueba',
            'apellidos' => 'Administrador',
            'correo' => uniqid('admin-', true) . '@example.test',
            'usuario' => uniqid('admin-'),
            'contraseña' => Hash::make('Secreta123'),
            'url_imagen' => '',
            'rol_id' => $rol->id,
            'telefono' => substr(uniqid(), -10),
            'direccion' => '',
            'estado' => $state,
        ]);
    }
}
