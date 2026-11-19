<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    private const API = 'https://api.example.test/api/clientes';

    private const TOKEN = 'customer-token-in-http-test';

    private const PROFILE = [
        'id' => 42,
        'nombres' => 'Elena',
        'apellidos' => 'Cruz',
        'correo' => 'elena@example.test',
        'telefono' => '3312345678',
        'imagen' => null,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['services.api.customer_base_url' => 'https://api.example.test/api']);
        Http::preventStrayRequests();
    }

    public function test_guest_can_use_cart_but_cannot_open_profile_and_can_register(): void
    {
        Http::fake([
            self::API.'/registro' => Http::response(['token' => self::TOKEN, 'cliente' => self::PROFILE], 201),
            self::API.'/perfil' => Http::response(['cliente' => self::PROFILE]),
        ]);

        $this->get(route('cart.index'))->assertOk()->assertSee(route('cliente.login'));
        $this->get(route('cliente.profile'))->assertRedirect(route('cliente.login'));
        $this->get(route('cliente.register'))->assertOk();
        $this->get(route('cliente.login'))->assertOk();
        Http::assertNothingSent();

        $this->post(route('cliente.register.store'), [
            'nombres' => 'Elena',
            'apellidos' => 'Cruz',
            'correo' => 'invalid-email',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors(['correo', 'password']);
        Http::assertNothingSent();

        $this->withSession(['cart' => [2 => 1]])->post(route('cliente.register.store'), [
            'nombres' => 'Elena',
            'apellidos' => 'Cruz',
            'correo' => self::PROFILE['correo'],
            'telefono' => self::PROFILE['telefono'],
            'password' => 'ClaveSegura-913',
            'password_confirmation' => 'ClaveSegura-913',
        ])->assertRedirect(route('cliente.profile'))
            ->assertSessionHas('api_customer_token', self::TOKEN)
            ->assertSessionHas('cart', [2 => 1]);

        $this->get(route('cliente.profile'))->assertOk()
            ->assertSee(self::PROFILE['correo'])
            ->assertSee('Elena')
            ->assertDontSee(self::TOKEN);

        Http::assertSent(fn (Request $request) => $request->url() === self::API.'/registro'
            && $request->method() === 'POST' && ! $request->hasHeader('Authorization'));
        $this->assertProtectedRequest('GET', '/perfil');
    }

    public function test_login_and_logout_keep_cart_and_remove_only_customer_auth(): void
    {
        Http::fake([
            self::API.'/login' => Http::response(['token' => self::TOKEN, 'cliente' => self::PROFILE]),
            self::API.'/logout' => Http::response(null, 204),
        ]);
        $this->withSession(['cart' => [2 => 1], 'api_admin_token' => 'independent-admin-session'])
            ->post(route('cliente.login.store'), [
                'correo' => self::PROFILE['correo'], 'password' => 'ClaveSegura-913',
            ])->assertRedirect(route('cliente.profile'))
            ->assertSessionHas('api_customer_token', self::TOKEN);

        $this->post(route('cliente.logout'))->assertRedirect()
            ->assertSessionMissing('api_customer_token')
            ->assertSessionMissing('api_customer_profile')
            ->assertSessionHas('cart', [2 => 1])
            ->assertSessionHas('api_admin_token', 'independent-admin-session');
        $this->get(route('cliente.profile'))->assertRedirect(route('cliente.login'));
        $this->assertProtectedRequest('POST', '/logout');
    }

    public function test_profile_operations_send_only_their_own_fields_and_bearer_token(): void
    {
        Http::fake([
            self::API.'/perfil' => Http::response(['cliente' => self::PROFILE]),
            self::API.'/perfil/imagen' => Http::response(['cliente' => self::PROFILE]),
            self::API.'/perfil/contrasena' => Http::response(null, 204),
        ]);
        $this->withSession(['api_customer_token' => self::TOKEN, 'api_customer_profile' => self::PROFILE]);

        $general = array_intersect_key(self::PROFILE, array_flip(['nombres', 'apellidos', 'correo', 'telefono']));
        $this->patch(route('cliente.profile.update'), $general + ['estado' => false, 'password' => 'ignored'])
            ->assertRedirect(route('cliente.profile'));
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a7L8AAAAASUVORK5CYII=');
        $this->post(route('cliente.profile.image'), [
            'imagen' => UploadedFile::fake()->createWithContent('perfil.png', $png),
            'correo' => 'ignored@example.test',
        ])->assertRedirect(route('cliente.profile'));
        $password = [
            'current_password' => 'ClaveSegura-913', 'password' => 'OtraClave-913',
            'password_confirmation' => 'OtraClave-913',
        ];
        $this->put(route('cliente.password.update'), $password + ['correo' => 'ignored@example.test'])
            ->assertRedirect(route('cliente.profile'));

        $this->assertProtectedRequest('PATCH', '/perfil', fn (Request $request) => $request->data() === $general);
        $this->assertProtectedRequest('POST', '/perfil/imagen', fn (Request $request) =>
            str_contains($request->header('Content-Type')[0] ?? '', 'multipart/form-data')
            && str_contains($request->body(), 'name="imagen"; filename="perfil.png"')
            && ! str_contains($request->body(), 'ignored@example.test')
        );
        $this->assertProtectedRequest('PUT', '/perfil/contrasena', fn (Request $request) => $request->data() === $password);
    }

    public function test_photo_service_failure_is_shown_only_in_the_photo_section(): void
    {
        $updated = array_replace(self::PROFILE, [
            'nombres' => 'María', 'apellidos' => 'Flores Soto',
            'correo' => 'maria@example.test', 'telefono' => '5500001234',
        ]);
        Http::fake([
            self::API.'/perfil/imagen' => Http::response(['code' => 'image_storage_unavailable'], 503),
            self::API.'/perfil' => Http::response(['cliente' => $updated]),
        ]);
        $this->withSession(['api_customer_token' => self::TOKEN]);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a7L8AAAAASUVORK5CYII=');

        $this->post(route('cliente.profile.image'), [
            'imagen' => UploadedFile::fake()->createWithContent('perfil.png', $png),
        ])->assertRedirect(route('cliente.profile'))->assertSessionHas('foto_error')->assertSessionMissing('error');

        $this->get(route('cliente.profile'))->assertOk()->assertSeeInOrder([
            'Fotografía', 'No se pudo conectar con el servicio de fotografías.', 'Actualizar fotografía',
        ]);

        $this->patch(route('cliente.profile.update'), $updated)
            ->assertRedirect(route('cliente.profile'))->assertSessionHas('datos_success');
        $this->get(route('cliente.profile'))->assertOk()->assertSee('Flores Soto')->assertSee('5500001234');
        $this->assertProtectedRequest('GET', '/perfil');
        $this->assertProtectedRequest('PATCH', '/perfil');
    }

    public function test_expired_token_does_not_clear_cart(): void
    {
        Http::fake([self::API.'/perfil' => Http::response(null, 401)]);
        $this->withSession(['api_customer_token' => self::TOKEN, 'cart' => [2 => 1]])
            ->get(route('cliente.profile'))
            ->assertRedirect(route('cliente.login'))
            ->assertSessionMissing('api_customer_token')
            ->assertSessionHas('cart', [2 => 1]);
    }

    private function assertProtectedRequest(string $method, string $path, ?callable $matches = null): void
    {
        Http::assertSent(fn (Request $request) => $request->method() === $method
            && $request->url() === self::API.$path
            && $request->hasHeader('Authorization', 'Bearer '.self::TOKEN)
            && ($matches === null || $matches($request)));
    }
}
