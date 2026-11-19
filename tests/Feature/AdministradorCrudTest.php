<?php

namespace Tests\Feature;

use App\Models\Administrador;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdministradorCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->authenticateWebAdministrator();
    }

    public function test_admin_resource_pages_and_mutations_use_the_protected_api(): void
    {
        $apiUrl = rtrim((string) config('services.api_admin.url'), '/');
        $record = [
            'id' => 17,
            'nombres' => 'Ana',
            'apellidos' => 'García',
            'correo' => 'ana@example.test',
            'usuario' => 'ana',
            'contraseña' => '$2y$12$stored-hash',
            'url_imagen' => '',
            'rol_id' => 1,
            'telefono' => '5512345678',
            'direccion' => '',
            'estado' => 'activo',
        ];

        Http::fake(function (ClientRequest $request) use ($apiUrl, $record) {
            if ($request->url() === $apiUrl . '/roles') {
                return Http::response(['data' => [['id' => 1, 'nombre' => 'Administrador']]]);
            }
            if ($request->url() === $apiUrl . '/administradores/17') {
                return Http::response(['data' => $record]);
            }
            if ($request->url() === $apiUrl . '/administradores' && $request->method() === 'GET') {
                return Http::response(['data' => [$record]]);
            }
            if ($request->method() === 'POST') {
                return Http::response(['data' => ['id' => 17]], 201);
            }

            return Http::response(['data' => ['id' => 17]]);
        });

        $this->withSession(['api_admin_token' => 'administrator-panel-token'])
            ->get('/admin/administradores')
            ->assertOk()
            ->assertSee('ana@example.test')
            ->assertDontSee('$2y$12$stored-hash');

        $this->get('/admin/administradores/17')
            ->assertOk()
            ->assertDontSee('$2y$12$stored-hash');
        $this->get('/admin/administradores/17/editar')
            ->assertOk()
            ->assertSee('Nueva contraseña');
        $this->get('/admin/administradores/crear')
            ->assertOk()
            ->assertSee('Confirmar contraseña');

        $this->post('/admin/administradores', [
            'nombres' => 'Nuevo',
            'apellidos' => 'Administrador',
            'correo' => 'nuevo@example.test',
            'usuario' => 'nuevo',
            'contraseña' => 'Secreta123',
            'contraseña_confirmation' => 'Secreta123',
            'url_imagen' => 'https://example.test/admin.png',
            'rol_id' => 1,
            'telefono' => '5511111111',
            'estado' => 'activo',
        ])->assertRedirect(route('admin.administradores.index'));

        $this->put('/admin/administradores/17', ['nombres' => 'Ana actualizada'])
            ->assertRedirect(route('admin.administradores.index'));
        $this->delete('/admin/administradores/17')
            ->assertRedirect(route('admin.administradores.index'));

        foreach (['GET', 'POST', 'PUT', 'DELETE'] as $method) {
            Http::assertSent(fn (ClientRequest $request) =>
                $request->method() === $method
                && str_starts_with($request->url(), $apiUrl . '/administradores')
                && $request->hasHeader('Authorization', 'Bearer administrator-panel-token')
            );
        }

        $this->assertDatabaseCount('administradores', 0);
    }

    public function test_legacy_admin_crud_urls_cannot_write_directly_to_eloquent(): void
    {
        $this->withSession(['api_admin_token' => 'administrator-panel-token'])
            ->get('/admin/listar')
            ->assertRedirect('/admin/administradores');

        $this->post('/admin/guardar', [
            'nombres' => 'No debe registrarse',
        ])->assertNotFound();

        $this->assertDatabaseCount('administradores', 0);
    }
}
