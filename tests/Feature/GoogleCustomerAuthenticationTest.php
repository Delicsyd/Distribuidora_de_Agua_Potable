<?php

namespace Tests\Feature;

use App\Models\Administrador;
use App\Models\Cliente;
use App\Models\Rol;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class GoogleCustomerAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.google.client_id' => 'test-google-client',
            'services.google.client_secret' => 'test-google-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);
    }

    public function test_customer_can_be_created_from_a_verified_google_profile_and_logged_in(): void
    {
        $this->mockGoogleUser($this->googleUser());

        $this->get(route('google.callback'))
            ->assertRedirect(route('catalogo.index'));

        $cliente = Cliente::where('google_id', 'google-customer-1')->firstOrFail();
        $this->assertSame('Ana', $cliente->nombres);
        $this->assertSame('Pérez', $cliente->apellidos);
        $this->assertSame('ana@example.test', $cliente->correo);
        $this->assertNull($cliente->telefono);
        $this->assertTrue($cliente->estado);
        $this->assertNotSame('Secreta123', $cliente->contraseña);
        $this->assertFalse(Hash::check('Secreta123', $cliente->contraseña));
        $this->assertAuthenticatedAs($cliente, 'cliente');
    }

    public function test_existing_password_customer_is_not_automatically_linked_by_email(): void
    {
        $cliente = Cliente::create([
            'nombres' => 'Nombre guardado',
            'apellidos' => 'Apellido guardado',
            'correo' => 'ana@example.test',
            'contraseña' => Hash::make('PasswordLocal123'),
            'telefono' => '5512345678',
            'estado' => true,
        ]);
        $passwordHash = $cliente->contraseña;
        $this->mockGoogleUser($this->googleUser());

        $this->get(route('google.callback'))
            ->assertRedirect(route('cliente.login'))
            ->assertSessionHasErrors('google');

        $cliente->refresh();
        $this->assertNull($cliente->google_id);
        $this->assertSame('Nombre guardado', $cliente->nombres);
        $this->assertSame($passwordHash, $cliente->contraseña);
        $this->assertDatabaseCount('clientes', 1);
        $this->assertGuest('cliente');
    }

    public function test_linked_google_account_can_update_its_email_without_reassigning_another_customer(): void
    {
        $cliente = Cliente::create([
            'nombres' => 'Ana',
            'apellidos' => 'Pérez',
            'correo' => 'ana-old@example.test',
            'contraseña' => Hash::make('PasswordLocal123'),
            'telefono' => '5512345678',
            'google_id' => 'google-customer-1',
            'estado' => true,
        ]);
        $this->mockGoogleUser($this->googleUser([
            'email' => 'ana-new@example.test',
        ]));

        $this->get(route('google.callback'))
            ->assertRedirect(route('catalogo.index'));

        $this->assertSame('ana-new@example.test', $cliente->fresh()->correo);
        $this->assertDatabaseCount('clientes', 1);
    }

    public function test_google_email_cannot_be_linked_to_a_different_existing_customer(): void
    {
        $linked = Cliente::create([
            'nombres' => 'Ana',
            'apellidos' => 'Pérez',
            'correo' => 'ana-old@example.test',
            'contraseña' => Hash::make('PasswordLocal123'),
            'telefono' => '5512345678',
            'google_id' => 'google-customer-1',
            'estado' => true,
        ]);
        $other = Cliente::create([
            'nombres' => 'Otra',
            'apellidos' => 'Persona',
            'correo' => 'ana-new@example.test',
            'contraseña' => Hash::make('PasswordLocal456'),
            'telefono' => '5512345679',
            'estado' => true,
        ]);
        $this->mockGoogleUser($this->googleUser([
            'email' => 'ana-new@example.test',
        ]));

        $this->get(route('google.callback'))
            ->assertRedirect(route('cliente.login'))
            ->assertSessionHasErrors('google');

        $this->assertSame('ana-old@example.test', $linked->fresh()->correo);
        $this->assertNull($other->fresh()->google_id);
        $this->assertGuest('cliente');
    }

    public function test_customer_google_login_does_not_replace_an_administrator_session(): void
    {
        $role = Rol::create(['nombre' => 'Administrador', 'estado' => true]);
        $admin = Administrador::create([
            'nombres' => 'Admin',
            'apellidos' => 'Prueba',
            'correo' => 'admin-google-test@example.test',
            'usuario' => 'admin-google-test',
            'contraseña' => Hash::make('PasswordAdmin123'),
            'url_imagen' => '',
            'rol_id' => $role->id,
            'telefono' => '5598765432',
            'direccion' => '',
            'estado' => 'Activo',
        ]);
        $this->actingAs($admin, 'admin');
        $this->mockGoogleUser($this->googleUser());

        $this->get(route('google.callback'))
            ->assertRedirect(route('catalogo.index'));

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertAuthenticated('cliente');
    }

    public function test_google_account_must_have_a_verified_email_and_active_customer_account(): void
    {
        $this->mockGoogleUser($this->googleUser([
            'user' => ['email_verified' => false],
        ]));

        $this->get(route('google.callback'))
            ->assertRedirect(route('cliente.login'))
            ->assertSessionHasErrors('google');
        $this->assertDatabaseCount('clientes', 0);

        $cliente = Cliente::create([
            'nombres' => 'Inactivo',
            'apellidos' => 'Cliente',
            'correo' => 'ana@example.test',
            'contraseña' => Hash::make('PasswordLocal123'),
            'telefono' => '5512345678',
            'estado' => false,
        ]);
        $this->mockGoogleUser($this->googleUser());

        $this->get(route('google.callback'))
            ->assertRedirect(route('cliente.login'))
            ->assertSessionHasErrors('google');
        $this->assertGuest('cliente');
        $this->assertNull($cliente->fresh()->google_id);
    }

    public function test_cancellation_and_missing_configuration_return_to_customer_login(): void
    {
        Socialite::shouldReceive('driver')->never();

        $this->get(route('google.callback', ['error' => 'access_denied']))
            ->assertRedirect(route('cliente.login'))
            ->assertSessionHasErrors('google');

        config(['services.google.client_secret' => null]);
        $this->get(route('google.login'))
            ->assertRedirect(route('cliente.login'))
            ->assertSessionHasErrors('google');

        $this->get(route('cliente.login'))
            ->assertOk()
            ->assertSee('Continuar con Google');
    }

    public function test_google_provider_errors_return_a_safe_login_error(): void
    {
        $provider = Mockery::mock();
        $provider->shouldReceive('user')
            ->once()
            ->andThrow(new \Laravel\Socialite\Two\InvalidStateException());
        Socialite::shouldReceive('driver')
            ->with('google')
            ->once()
            ->andReturn($provider);

        $this->get(route('google.callback'))
            ->assertRedirect(route('cliente.login'))
            ->assertSessionHasErrors('google');

        $this->assertDatabaseCount('clientes', 0);
    }

    public function test_customer_logout_does_not_clear_an_administrator_session(): void
    {
        $role = Rol::create(['nombre' => 'Administrador', 'estado' => true]);
        $admin = new Administrador([
            'rol_id' => $role->id,
            'estado' => 'Activo',
        ]);
        $admin->setRelation('rol', $role);
        $cliente = Cliente::create([
            'nombres' => 'Ana',
            'apellidos' => 'Pérez',
            'correo' => 'ana@example.test',
            'contraseña' => Hash::make('PasswordLocal123'),
            'telefono' => null,
            'google_id' => 'google-customer-1',
            'estado' => true,
        ]);
        $this->actingAs($admin, 'admin')->actingAs($cliente, 'cliente');

        $this->post(route('cliente.logout'))
            ->assertRedirect(route('catalogo.index'));

        $this->assertGuest('cliente');
        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_customer_only_logout_route_redirects_guests_to_customer_login(): void
    {
        $this->post(route('cliente.logout'))
            ->assertRedirect(route('cliente.login'));
    }

    private function googleUser(array $overrides = []): GoogleUser
    {
        $attributes = array_merge([
            'id' => 'google-customer-1',
            'name' => 'Ana Pérez',
            'email' => 'ana@example.test',
        ], $overrides);
        $user = GoogleUser::fake($attributes);
        $user->setRaw(array_merge([
            'id' => 'google-customer-1',
            'email_verified' => true,
            'given_name' => 'Ana',
            'family_name' => 'Pérez',
        ], $overrides['user'] ?? []));

        return $user;
    }

    private function mockGoogleUser(GoogleUser $user): void
    {
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn($user);

        Socialite::shouldReceive('driver')
            ->with('google')
            ->once()
            ->andReturn($provider);
    }
}
