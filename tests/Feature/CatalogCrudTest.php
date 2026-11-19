<?php

namespace Tests\Feature;

use App\Models\Administrador;
use App\Models\Rol;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CatalogCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Rol::create(['nombre' => 'Administrador', 'estado' => true]);
        $admin = Administrador::create([
            'nombres' => 'Prueba',
            'apellidos' => 'Administrador',
            'correo' => 'catalog-admin@example.test',
            'usuario' => 'catalog-admin',
            'contraseña' => Hash::make('Secreta123'),
            'url_imagen' => '',
            'rol_id' => $role->id,
            'telefono' => '5512345678',
            'direccion' => '',
            'estado' => 'Activo',
        ]);
        $this->actingAs($admin, 'admin');
    }

    public function test_product_and_category_crud_use_the_protected_api(): void
    {
        $apiUrl = rtrim((string) config('services.api_admin.url'), '/');
        $product = [
            'id' => 17,
            'nombre' => 'Garrafón retornable',
            'categoria_id' => 1,
            'presentacion_id' => 1,
            'marca_id' => 1,
            'precio' => 125.5,
            'existencia' => 7,
            'estado' => true,
        ];

        Http::fake(function (ClientRequest $request) use ($apiUrl, $product) {
            $path = parse_url($request->url(), PHP_URL_PATH);

            if ($path === parse_url($apiUrl . '/productos', PHP_URL_PATH)
                && $request->method() === 'GET') {
                return Http::response(['data' => [$product]]);
            }

            if ($request->method() === 'GET') {
                if (preg_match('/\/\d+$/', (string) $path)) {
                    return Http::response(['data' => [
                        'id' => 17,
                        'nombre' => 'Registro de prueba',
                        'estado' => true,
                    ]]);
                }

                return Http::response(['data' => []]);
            }

            return Http::response(
                ['data' => ['id' => 17]],
                $request->method() === 'POST' ? 201 : 200
            );
        });

        $this->withSession(['api_admin_token' => 'catalog-api-token'])
            ->get('/categorias/listar')
            ->assertOk()
            ->assertViewIs('admin.recursos.index')
            ->assertSee('Otros módulos');

        $this->post('/categorias/guardar', [
            'nombre' => 'Accesorios',
            'estado' => '1',
        ])->assertRedirect(route('admin.categorias.index'));

        $this->put('/categorias/actualizar', [
            'id' => 7,
            'nombre' => 'Accesorios para agua',
        ])->assertRedirect(route('admin.categorias.index'));

        $this->delete('/categorias/borrar', ['id' => 7])
            ->assertRedirect(route('admin.categorias.index'));

        $this->post('/admin/productos', [
            'nombre' => 'Garrafón retornable',
            'categoria_id' => 1,
            'presentacion_id' => 1,
            'marca_id' => 1,
            'precio' => '125.50',
            'existencia' => 7,
            'descuento' => 0,
            'estado' => '1',
        ])->assertRedirect(route('admin.productos.index'))
            ->assertSessionHas('success', 'Producto registrado correctamente.');

        $this->get('/admin/productos')
            ->assertOk()
            ->assertSee('Garrafón retornable');

        $this->put('/admin/productos/17', [
            'nombre' => 'Garrafón actualizado',
            'precio' => '140.00',
        ])->assertRedirect(route('admin.productos.index'))
            ->assertSessionHas('success', 'Producto actualizado correctamente.');

        $this->delete('/admin/productos/17')
            ->assertRedirect(route('admin.productos.index'))
            ->assertSessionHas('success', 'Producto eliminado correctamente.');

        foreach ([
            ['GET', '/categorias'],
            ['POST', '/categorias'],
            ['PUT', '/categorias/7'],
            ['DELETE', '/categorias/7'],
            ['GET', '/productos'],
            ['POST', '/productos'],
            ['PUT', '/productos/17'],
            ['DELETE', '/productos/17'],
        ] as [$method, $path]) {
            Http::assertSent(fn (ClientRequest $request) =>
                $request->method() === $method
                && str_starts_with($request->url(), $apiUrl . $path)
                && $request->hasHeader('Authorization', 'Bearer catalog-api-token')
            );
        }

        $this->assertDatabaseCount('categorias', 0);
        $this->assertDatabaseCount('productos', 0);
    }

    public function test_brand_and_presentation_legacy_routes_use_api_and_the_admin_layout(): void
    {
        $apiUrl = rtrim((string) config('services.api_admin.url'), '/');
        Http::fake(function (ClientRequest $request) {
            if ($request->method() === 'GET') {
                if (preg_match('/\/\d+$/', (string) parse_url($request->url(), PHP_URL_PATH))) {
                    return Http::response(['data' => [
                        'id' => 3,
                        'nombre' => 'Registro de prueba',
                        'estado' => true,
                    ]]);
                }

                return Http::response(['data' => []]);
            }

            return Http::response(
                ['data' => ['id' => 3]],
                $request->method() === 'POST' ? 201 : 200
            );
        });

        $this->withSession(['api_admin_token' => 'legacy-catalog-token'])
            ->get('/marcas/listar')
            ->assertOk()
            ->assertViewIs('admin.recursos.index');

        $this->get('/presentaciones/mostrar?id=3')
            ->assertOk()
            ->assertViewIs('admin.recursos.show')
            ->assertSee('Distribuidora · Administración')
            ->assertSee('Cerrar sesión');

        $this->get('/marcas/editar/3')
            ->assertOk()
            ->assertViewIs('admin.recursos.form');

        $this->post('/marcas/guardar', [
            'nombre' => 'Marca alterna',
            'estado' => '1',
        ])->assertRedirect(route('admin.marcas.index'));

        $this->put('/presentaciones/actualizar/3', [
            'nombre' => 'Presentación alterna',
            'id' => 3,
        ])->assertRedirect(route('admin.presentaciones.index'));

        $this->delete('/marcas/borrar/3')
            ->assertRedirect(route('admin.marcas.index'));

        foreach ([
            ['GET', '/marcas'],
            ['GET', '/presentaciones/3'],
            ['POST', '/marcas'],
            ['PUT', '/presentaciones/3'],
            ['DELETE', '/marcas/3'],
        ] as [$method, $path]) {
            Http::assertSent(fn (ClientRequest $request) =>
                $request->method() === $method
                && str_starts_with($request->url(), $apiUrl . $path)
                && $request->hasHeader('Authorization', 'Bearer legacy-catalog-token')
            );
        }

        $this->assertDatabaseCount('marcas', 0);
        $this->assertDatabaseCount('presentaciones', 0);
    }
}
