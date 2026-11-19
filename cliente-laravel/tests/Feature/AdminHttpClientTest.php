<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminHttpClientTest extends TestCase
{
    private const API = 'https://api.example.test/api';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['services.api.base_url' => self::API, 'services.api.admin_base_url' => null]);
        Http::preventStrayRequests();
    }

    public function test_admin_lifecycle_validates_and_revokes_the_session_token_through_the_api(): void
    {
        $password = Str::random(16);
        $token = Str::random(32);

        Http::fake([
            self::API.'/login' => Http::response([
                'administrador' => ['id' => 5, 'nombres' => 'Operadora'],
                'token' => $token,
            ]),
            self::API.'/me' => Http::sequence()
                ->push(['administrador' => ['id' => 5]])
                ->push(['message' => 'Unauthenticated.'], 401),
            self::API.'/logout' => Http::response(['message' => 'Sesión cerrada.']),
        ]);

        $this->get('/admin/inicio')->assertRedirect('/admin/login');
        Http::assertNothingSent();

        $this->post('/admin/login', ['usuario' => 'operadora', 'password' => $password])
            ->assertRedirect('/admin/inicio')
            ->assertSessionHas('api_admin_token', $token);

        $this->get('/admin/inicio')
            ->assertOk()
            ->assertSee('Operadora')
            ->assertDontSee($token);

        $this->post('/admin/logout')
            ->assertRedirect('/admin/login')
            ->assertSessionMissing('api_admin_token');

        $this->withSession(['api_admin_token' => $token])
            ->get('/admin/productos')
            ->assertRedirect('/admin/login')
            ->assertSessionMissing('api_admin_token');

        Http::assertSent(fn (Request $request) =>
            $request->url() === self::API.'/login'
            && $request->method() === 'POST'
            && $request['usuario'] === 'operadora'
            && $request['contraseña'] === $password
            && ! $request->hasHeader('Authorization')
        );

        Http::assertSent(fn (Request $request) =>
            $request->url() === self::API.'/logout'
            && $request->method() === 'POST'
            && $request->hasHeader('Authorization', 'Bearer '.$token)
        );
    }

    public function test_admin_actions_forward_all_resource_methods_with_the_bearer_token(): void
    {
        $token = Str::random(32);
        $this->withSession(['api_admin_token' => $token]);

        Http::fake(function (Request $request) {
            if ($request->url() === self::API.'/me') {
                return Http::response(['administrador' => ['id' => 5]]);
            }

            $record = [
                'id' => 12,
                'nombre' => 'Registro de prueba',
                'estado' => true,
                'imagen' => 'https://images.example.test/agua.png',
                'imagen_secundaria' => 'https://images.example.test/agua-2.png',
                'imagen_terciaria' => 'https://images.example.test/agua-3.png',
            ];

            return match ($request->method()) {
                'GET' => Http::response([
                    'data' => str_ends_with($request->url(), '/12') ? $record : [$record],
                ]),
                'POST' => Http::response(['data' => $record], 201),
                'DELETE' => Http::response(['message' => 'Registro eliminado.']),
                default => Http::response(['data' => $record]),
            };
        });

        $resources = ['administradores', 'productos', 'proveedores', 'clientes', 'pedidos'];

        foreach ($resources as $resource) {
            $path = '/admin/'.$resource;

            $this->get($path)->assertOk()->assertViewIs('admin.recursos.index');
            $this->get($path.'/12')->assertOk()->assertViewIs('admin.recursos.show');

            if ($resource !== 'pedidos') {
                $this->get($path.'/crear')->assertOk()->assertViewIs('admin.recursos.form');
                $this->get($path.'/12/editar')->assertOk()->assertViewIs('admin.recursos.form');
                $this->post($path, ['estado' => '1'])->assertRedirect($path);
                $this->put($path.'/12', ['estado' => '1'])->assertRedirect($path);
            }

            $this->delete($path.'/12')->assertRedirect($path);
        }

        $this->patch('/admin/productos/12', ['estado' => '0'])->assertRedirect('/admin/productos');
        $this->get('/admin/productos/12')
            ->assertOk()
            ->assertSee('src="https://images.example.test/agua.png"', false)
            ->assertSee('src="https://images.example.test/agua-2.png"', false)
            ->assertSee('src="https://images.example.test/agua-3.png"', false);

        $this->get('/admin/pedidos/crear')->assertNotFound();
        $this->post('/admin/pedidos')->assertMethodNotAllowed();
        $this->put('/admin/pedidos/12')->assertMethodNotAllowed();

        foreach (Http::recorded() as [$request]) {
            $this->assertTrue($request->hasHeader('Authorization', 'Bearer '.$token));
        }

        foreach ($resources as $resource) {
            $operations = $resource === 'pedidos'
                ? ['GET' => '/12', 'DELETE' => '/12']
                : ['GET' => '/12', 'POST' => '', 'PUT' => '/12', 'DELETE' => '/12'];

            foreach ($operations as $method => $suffix) {
                Http::assertSent(fn (Request $request) =>
                    $request->method() === $method && $request->url() === self::API.'/'.$resource.$suffix
                );
            }
        }

        Http::assertSent(fn (Request $request) =>
            $request->method() === 'PATCH'
            && $request->url() === self::API.'/productos/12'
            && $request->data() === ['estado' => '0']
        );
    }

    public function test_product_forms_forward_three_images_as_multipart(): void
    {
        $token = Str::random(32);
        $fields = ['imagen', 'imagen_secundaria', 'imagen_terciaria'];
        $this->withSession(['api_admin_token' => $token]);

        Http::fake(fn (Request $request) => Http::response(match (true) {
            $request->url() === self::API.'/me' => ['administrador' => ['id' => 5]],
            str_ends_with($request->url(), '/productos/12') => ['data' => ['id' => 12, 'nombre' => 'Producto']],
            default => ['data' => []],
        }));

        foreach (['/admin/productos/crear', '/admin/productos/12/editar'] as $form) {
            $response = $this->get($form)->assertOk();
            foreach ($fields as $field) {
                $response->assertSee('name="archivo_'.$field.'"', false);
            }
        }

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a7L8AAAAASUVORK5CYII=');
        foreach (['/admin/productos' => '', '/admin/productos/12' => '/12'] as $form => $suffix) {
            $payload = $suffix === '' ? [] : ['_method' => 'PUT'];
            foreach ($fields as $field) {
                $payload['archivo_'.$field] = UploadedFile::fake()->createWithContent($field.'.png', $png);
            }
            $this->post($form, $payload)->assertRedirect('/admin/productos');

            Http::assertSent(function (Request $request) use ($suffix, $token, $fields): bool {
                if ($request->method() !== 'POST'
                    || $request->url() !== self::API.'/productos'.$suffix
                    || ! $request->hasHeader('Authorization', 'Bearer '.$token)
                    || ! str_contains($request->header('Content-Type')[0] ?? '', 'multipart/form-data')) {
                    return false;
                }

                foreach ($fields as $field) {
                    if (! str_contains($request->body(), 'name="'.$field.'"; filename="'.$field.'.png"')) {
                        return false;
                    }
                }

                return str_contains($request->body(), 'name="_method"') === ($suffix !== '');
            });
        }
    }

    public function test_admin_uses_its_configured_api_and_explains_image_storage_failure(): void
    {
        $adminApi = self::API.'/admin-backend';
        config(['services.api.admin_base_url' => $adminApi]);
        $this->withSession(['api_admin_token' => Str::random(32)]);
        Http::fake([
            $adminApi.'/me' => Http::response(['administrador' => ['id' => 5]]),
            $adminApi.'/productos/12' => Http::response(['code' => 'image_storage_unavailable'], 503),
        ]);

        $this->from('/admin/productos/12/editar')->put('/admin/productos/12', ['nombre' => 'Agua'])
            ->assertRedirect('/admin/productos/12/editar')
            ->assertSessionHas('error', fn (string $message) => str_contains($message, 'servicio de imágenes'))
            ->assertSessionHasInput('nombre', 'Agua');
    }

    public function test_validation_repopulation_omits_passwords_after_api_and_local_errors(): void
    {
        $password = Str::random(16);
        $this->withSession(['api_admin_token' => Str::random(32)]);

        Http::fake([
            self::API.'/me' => Http::response(['administrador' => ['id' => 5]]),
            self::API.'/administradores' => Http::response([
                'message' => 'Los datos enviados no son válidos.',
                'errors' => ['contraseña' => ['Confirma la contraseña.']],
            ], 422),
        ]);

        $fields = [
            'usuario' => 'operadora',
            'password' => $password,
            'password_confirmation' => $password,
        ];

        $this->from('/admin/administradores/crear')->post('/admin/administradores', $fields)
            ->assertRedirect('/admin/administradores/crear')
            ->assertSessionHasErrors('password')
            ->assertSessionHasInput('usuario', 'operadora')
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');

        $this->from('/admin/administradores/crear')->post('/admin/administradores', $fields + ['url_imagen' => 'invalid-url'])
            ->assertRedirect('/admin/administradores/crear')
            ->assertSessionHasErrors('url_imagen')
            ->assertSessionHasInput('usuario', 'operadora')
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');
    }
}
