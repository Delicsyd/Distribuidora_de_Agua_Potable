<?php

namespace Tests\Feature;

use App\Models\Administrador;
use App\Models\Rol;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LegacyResourceCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Rol::create(['nombre' => 'Administrador', 'estado' => true]);
        $admin = Administrador::create([
            'nombres' => 'Prueba',
            'apellidos' => 'Administrador',
            'correo' => 'crud-admin@example.test',
            'usuario' => 'crud-admin',
            'contraseña' => Hash::make('Secreta123'),
            'url_imagen' => '',
            'rol_id' => $role->id,
            'telefono' => '5598765432',
            'direccion' => '',
            'estado' => 'Activo',
        ]);

        $this->actingAs($admin, 'admin');
    }

    public function test_legacy_admin_crud_routes_use_the_protected_api_and_shared_layout(): void
    {
        $apiUrl = rtrim((string) config('services.api_admin.url'), '/');
        $resources = [
            'categorias',
            'direcciones',
            'entregas',
            'marcas',
            'metodos-pago',
            'presentaciones',
            'productos-pedido',
            'repartidores',
            'roles',
            'usuarios',
        ];

        Http::fake(function (ClientRequest $request) {
            $path = (string) parse_url($request->url(), PHP_URL_PATH);

            if ($request->method() === 'GET') {
                return preg_match('/\/\d+$/', $path)
                    ? Http::response(['data' => [
                        'id' => 7,
                        'nombre' => 'Registro de prueba',
                        'estado' => true,
                    ]])
                    : Http::response(['data' => []]);
            }

            if ($request->method() === 'DELETE') {
                return Http::response(['message' => 'Registro eliminado correctamente.']);
            }

            return Http::response(
                ['data' => ['id' => 7]],
                $request->method() === 'POST' ? 201 : 200
            );
        });

        $this->withSession(['api_admin_token' => 'legacy-api-token']);

        foreach ($resources as $resource) {
            $this->get("/{$resource}/listar")
                ->assertOk()
                ->assertViewIs('admin.recursos.index');
            $this->get("/{$resource}/mostrar/7")
                ->assertOk()
                ->assertViewIs('admin.recursos.show');
            $this->get("/{$resource}/editar/7")
                ->assertOk()
                ->assertViewIs('admin.recursos.form');
            $this->post("/{$resource}/guardar", ['nombre' => 'Registro de prueba'])
                ->assertRedirect(route("admin.{$resource}.index"));
            $this->put("/{$resource}/actualizar/7", [
                'id' => 7,
                'nombre' => 'Registro actualizado',
            ])->assertRedirect(route("admin.{$resource}.index"));
            $this->delete("/{$resource}/borrar/7")
                ->assertRedirect(route("admin.{$resource}.index"));

            foreach (['GET', 'POST', 'PUT', 'DELETE'] as $method) {
                Http::assertSent(fn (ClientRequest $request) =>
                    $request->method() === $method
                    && str_starts_with($request->url(), $apiUrl . '/' . $resource)
                    && $request->hasHeader('Authorization', 'Bearer legacy-api-token')
                );
            }
        }

        $this->get('/categorias/mostrar?id=7')
            ->assertOk()
            ->assertSee('Distribuidora · Administración')
            ->assertSee('Cerrar sesión');
        $this->get('/marcas/editar?id=7')->assertOk();
        $this->put('/categorias/actualizar', [
            'id' => 7,
            'nombre' => 'Registro actualizado por alias',
        ])->assertRedirect(route('admin.categorias.index'));
        $this->delete('/marcas/borrar', ['id' => 7])
            ->assertRedirect(route('admin.marcas.index'));

        Http::assertSent(fn (ClientRequest $request) =>
            $request->url() === $apiUrl . '/categorias/7'
            && $request->method() === 'GET'
            && $request->hasHeader('Authorization', 'Bearer legacy-api-token')
        );
        Http::assertSent(fn (ClientRequest $request) =>
            $request->url() === $apiUrl . '/marcas/7'
            && $request->method() === 'DELETE'
            && $request->hasHeader('Authorization', 'Bearer legacy-api-token')
        );

        $this->assertDatabaseCount('categorias', 0);
        $this->assertDatabaseCount('marcas', 0);
        $this->assertDatabaseCount('direcciones', 0);
    }

    public function test_order_detail_uses_the_api_and_administrative_layout(): void
    {
        $apiUrl = rtrim((string) config('services.api_admin.url'), '/');
        Http::fake([
            $apiUrl . '/pedidos' => Http::response(['data' => [[
                'id' => 42,
                'cliente_id' => 8,
                'metodo_pago_id' => 2,
                'fecha' => '2026-11-17',
                'iva' => 0,
                'descuento' => 0,
                'total' => 125,
                'estado' => true,
            ]]]),
            $apiUrl . '/pedidos/42' => Http::response(['data' => [
                'id' => 42,
                'cliente_id' => 8,
                'metodo_pago_id' => 2,
                'fecha' => '2026-11-17',
                'iva' => 0,
                'descuento' => 0,
                'total' => 125,
                'estado' => true,
            ]]),
        ]);

        $this->withSession(['api_admin_token' => 'order-detail-token'])
            ->get('/admin/pedidos')
            ->assertOk()
            ->assertSee(route('admin.pedidos.show', 42));

        $this->get('/admin/pedidos/42')
            ->assertOk()
            ->assertViewIs('admin.recursos.show')
            ->assertSee('Detalle de Pedidos')
            ->assertSee('42')
            ->assertSee('Distribuidora · Administración')
            ->assertSee('Cerrar sesión');

        Http::assertSent(fn (ClientRequest $request) =>
            $request->url() === $apiUrl . '/pedidos/42'
            && $request->method() === 'GET'
            && $request->hasHeader('Authorization', 'Bearer order-detail-token')
        );
    }

    public function test_legacy_crud_views_render_inside_the_administrative_layout(): void
    {
        $this->view('categorias.listado', [
            'modulo' => 'Categorías',
            'ruta' => '/categorias',
            'modelo' => 'Categoria',
            'campos' => [
                'nombre' => ['etiqueta' => 'Nombre', 'tipo' => 'text'],
            ],
            'registros' => [],
        ])
            ->assertSee('Listado de Categorías')
            ->assertSee('Distribuidora · Administración')
            ->assertSee('Cerrar sesión');
    }
}
