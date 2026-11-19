<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ClienteCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->authenticateWebAdministrator();
    }

    public function test_client_list_detail_and_edit_pages_read_from_the_api(): void
    {
        $apiUrl = rtrim((string) config('services.api_admin.url'), '/');
        Http::fake([
            $apiUrl . '/clientes' => Http::response(['data' => [[
                'id' => 7,
                'nombres' => 'María',
                'apellidos' => 'López',
                'correo' => 'maria@example.test',
                'telefono' => '5512345678',
                'estado' => true,
            ]]]),
            $apiUrl . '/clientes/7' => Http::response(['data' => [
                'id' => 7,
                'nombres' => 'María',
                'apellidos' => 'López',
                'correo' => 'maria@example.test',
                'contraseña' => '$2y$12$stored-hash',
                'telefono' => '5512345678',
                'estado' => true,
            ]]),
        ]);

        $this->withSession(['api_admin_token' => 'client-panel-token'])
            ->get('/admin/clientes')
            ->assertOk()
            ->assertSee('María')
            ->assertSee('maria@example.test');

        $this->get('/admin/clientes/7')
            ->assertOk()
            ->assertSee('María')
            ->assertDontSee('$2y$12$stored-hash');

        $this->get('/admin/clientes/7/editar')
            ->assertOk()
            ->assertSee('name="contraseña"', false)
            ->assertDontSee('$2y$12$stored-hash');

        Http::assertSent(fn (ClientRequest $request) =>
            str_starts_with($request->url(), $apiUrl . '/clientes')
            && $request->hasHeader('Authorization', 'Bearer client-panel-token')
        );
    }

    public function test_client_create_update_delete_and_validation_use_api_responses(): void
    {
        $apiUrl = rtrim((string) config('services.api_admin.url'), '/');
        $responseStatus = 200;
        $responseBody = ['data' => ['id' => 17]];
        Http::fake(function () use (&$responseStatus, &$responseBody) {
            return Http::response($responseBody, $responseStatus);
        });

        $this->withSession(['api_admin_token' => 'client-write-token'])
            ->post('/admin/clientes', [
                'nombres' => 'María',
                'apellidos' => 'López',
                'correo' => 'maria@example.test',
                'contraseña' => 'Secreta123',
                'telefono' => '5512345678',
                'estado' => '1',
            ])
            ->assertRedirect(route('admin.clientes.index'))
            ->assertSessionHas('success');

        $this->put('/admin/clientes/17', ['nombres' => 'María Elena'])
            ->assertRedirect(route('admin.clientes.index'));
        $this->delete('/admin/clientes/17')
            ->assertRedirect(route('admin.clientes.index'));

        foreach (['POST', 'PUT', 'DELETE'] as $method) {
            Http::assertSent(fn (ClientRequest $request) =>
                $request->method() === $method
                && str_starts_with($request->url(), $apiUrl . '/clientes')
                && $request->hasHeader('Authorization', 'Bearer client-write-token')
            );
        }
        $this->assertDatabaseCount('clientes', 0);

        $responseStatus = 422;
        $responseBody = [
            'errors' => ['correo' => ['El correo ya está registrado.']],
        ];

        $this->withSession(['api_admin_token' => 'client-write-token'])
            ->from('/admin/clientes/crear')
            ->post('/admin/clientes', [
                'nombres' => 'María',
                'contraseña' => 'NoDebeGuardarse123',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('correo')
            ->assertSessionMissing('_old_input.contraseña');
    }

    public function test_client_routes_require_an_api_token_even_for_an_authenticated_web_session(): void
    {
        $this->get('/admin/clientes')
            ->assertRedirect(route('admin.login'));

        Http::assertNothingSent();
    }
}
