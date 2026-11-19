<?php

namespace Tests\Feature;

use App\Models\Administrador;
use App\Models\Cliente;
use App\Models\Rol;
use App\Services\CloudinaryImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerApiTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/api/clientes';

    public function test_registration_requires_post_and_rejects_weak_passwords(): void
    {
        $this->getJson(self::BASE.'/registro')->assertMethodNotAllowed();

        $this->postJson(self::BASE.'/registro', array_replace($this->registration(), [
            'password' => 'debil',
            'password_confirmation' => 'debil',
        ]))->assertUnprocessable()->assertJsonValidationErrors('password');

        $this->assertDatabaseCount('clientes', 0);
    }

    private const PASSWORD = 'Contraseña-Original-123';

    public function test_registration_hashes_password_and_returns_a_limited_profile_and_a_bearer_token(): void
    {
        $response = $this->postJson(self::BASE.'/registro', $this->registration())
            ->assertCreated()
            ->assertJsonStructure(['token', 'cliente' => ['id', 'nombres', 'apellidos', 'correo', 'telefono', 'imagen']])
            ->assertJsonMissingPath('cliente.contraseña')
            ->assertJsonMissingPath('cliente.google_id')
            ->assertJsonPath('cliente.telefono', null);

        $customer = Cliente::findOrFail($response->json('cliente.id'));
        $this->assertTrue(Hash::check(self::PASSWORD, $customer->getAuthPassword()));
        $this->assertTrue($customer->estado);

        $this->getJson(self::BASE.'/perfil', $this->bearer($response->json('token')))
            ->assertOk()
            ->assertJsonPath('cliente', $response->json('cliente'));

        $this->postJson(self::BASE.'/registro', $this->registration())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('correo');
        $this->assertDatabaseCount('clientes', 1);
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_inactive_customers_cannot_sign_in_or_use_a_previously_issued_token(): void
    {
        $registered = $this->postJson(self::BASE.'/registro', $this->registration())->assertCreated();
        Cliente::findOrFail($registered->json('cliente.id'))->update(['estado' => false]);

        $this->postJson(self::BASE.'/login', ['correo' => $this->registration()['correo'], 'password' => self::PASSWORD])
            ->assertUnauthorized()
            ->assertJsonMissingPath('token');

        $response = $this->getJson(self::BASE.'/perfil', $this->bearer($registered->json('token')));
        $this->assertContains($response->status(), [401, 403]);
        $response->assertJsonMissingPath('cliente');
    }

    public function test_customer_and_admin_bearer_tokens_are_isolated_and_customer_session_alone_is_rejected(): void
    {
        $this->getJson(self::BASE.'/perfil')->assertUnauthorized();
        $registered = $this->postJson(self::BASE.'/registro', $this->registration())->assertCreated();
        $customer = Cliente::findOrFail($registered->json('cliente.id'));
        $role = Rol::create(['nombre' => 'Administrador', 'estado' => true]);
        $administrator = Administrador::create([
            'nombres' => 'Admin',
            'apellidos' => 'Prueba',
            'correo' => 'admin@example.test',
            'usuario' => 'admin-prueba',
            'contraseña' => Hash::make(self::PASSWORD),
            'url_imagen' => 'https://example.test/admin.png',
            'rol_id' => $role->id,
            'telefono' => '5500000000',
            'estado' => 'Activo',
        ]);

        $adminToken = $administrator->createToken('test-admin', ['admin'])->plainTextToken;
        $this->getJson(self::BASE.'/perfil', $this->bearer($adminToken))->assertUnauthorized();
        $this->getJson('/api/administradores', $this->bearer($registered->json('token')))->assertUnauthorized();

        Auth::forgetGuards();
        $this->actingAs($customer, 'cliente')->getJson(self::BASE.'/perfil')->assertUnauthorized();
    }

    public function test_profile_update_and_validated_image_upload_use_the_authenticated_customer(): void
    {
        $registered = $this->postJson(self::BASE.'/registro', $this->registration())->assertCreated();
        $token = $registered->json('token');
        $id = $registered->json('cliente.id');
        $this->patchJson(self::BASE.'/perfil', [
            'nombres' => 'Alicia',
            'telefono' => '5512345678',
        ], $this->bearer($token))
            ->assertOk()
            ->assertJsonPath('cliente.id', $id)
            ->assertJsonPath('cliente.nombres', 'Alicia')
            ->assertJsonPath('cliente.apellidos', 'López')
            ->assertJsonPath('cliente.telefono', '5512345678');
        $this->patchJson(self::BASE.'/perfil', ['telefono' => '123'], $this->bearer($token))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('telefono');

        $this->post(self::BASE.'/perfil/imagen', [
            'imagen' => UploadedFile::fake()->create('documento.txt'),
        ], $this->bearer($token) + ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('imagen');

        $imageUrl = 'https://res.cloudinary.com/example/image/upload/perfil.png';
        $this->mock(CloudinaryImageService::class)
            ->shouldReceive('subir')
            ->once()
            ->andReturn($imageUrl);

        $image = UploadedFile::fake()->createWithContent(
            'perfil.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p6sAAAAASUVORK5CYII=')
        );

        $this->post(self::BASE.'/perfil/imagen', ['imagen' => $image], $this->bearer($token) + ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('cliente.id', $id)
            ->assertJsonPath('cliente.imagen', $imageUrl);
        $this->assertDatabaseHas('clientes', ['id' => $id, 'imagen' => $imageUrl]);
    }

    public function test_password_change_revokes_other_tokens_and_logout_revokes_the_current_token(): void
    {
        $registered = $this->postJson(self::BASE.'/registro', $this->registration())->assertCreated();
        $login = ['correo' => $this->registration()['correo'], 'password' => self::PASSWORD];
        $secondToken = $this->postJson(self::BASE.'/login', $login)->assertOk()->json('token');
        $originalToken = $registered->json('token');
        $newPassword = 'Contraseña-Nueva-456';

        $payload = ['current_password' => 'incorrecta', 'password' => $newPassword, 'password_confirmation' => $newPassword];
        $this->putJson(self::BASE.'/perfil/contrasena', $payload)->assertUnauthorized();
        $this->putJson(self::BASE.'/perfil/contrasena', $payload, $this->bearer($originalToken))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $payload['current_password'] = self::PASSWORD;
        $this->putJson(self::BASE.'/perfil/contrasena', array_replace($payload, [
            'password_confirmation' => 'Distinta123',
        ]), $this->bearer($originalToken))->assertUnprocessable()->assertJsonValidationErrors('password');

        $customer = Cliente::findOrFail($registered->json('cliente.id'));
        $this->assertTrue(Hash::check(self::PASSWORD, $customer->getAuthPassword()));
        $this->putJson(self::BASE.'/perfil/contrasena', $payload, $this->bearer($originalToken))->assertNoContent();
        $this->assertTrue(Hash::check($newPassword, $customer->refresh()->getAuthPassword()));
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->getJson(self::BASE.'/perfil', $this->bearer($secondToken))->assertUnauthorized();
        $this->getJson(self::BASE.'/perfil', $this->bearer($originalToken))->assertOk();
        $this->postJson(self::BASE.'/login', $login)->assertUnauthorized();

        $login['password'] = $newPassword;
        $this->postJson(self::BASE.'/login', $login)->assertOk()->assertJsonStructure(['token', 'cliente']);
        $this->postJson(self::BASE.'/logout', [], $this->bearer($originalToken))->assertNoContent();
        $this->getJson(self::BASE.'/perfil', $this->bearer($originalToken))->assertUnauthorized();
    }

    private function registration(): array
    {
        return [
            'nombres' => 'Ana',
            'apellidos' => 'López',
            'correo' => 'ana@example.test',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ];
    }

    private function bearer(string $token): array
    {
        Auth::forgetGuards();

        return ['Authorization' => 'Bearer '.$token];
    }
}
