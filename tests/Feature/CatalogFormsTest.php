<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Administrador;
use App\Models\Cliente;
use App\Models\Direccion;
use App\Models\Marca;
use App\Models\MetodoPago;
use App\Models\Pedido;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Models\Repartidor;
use App\Models\Rol;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CatalogFormsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Rol::create(['nombre' => 'Administrador', 'estado' => true]);
        $admin = Administrador::create([
            'nombres' => 'Prueba',
            'apellidos' => 'Administrador',
            'correo' => 'forms-admin@example.test',
            'usuario' => 'forms-admin',
            'contraseña' => Hash::make('Secreta123'),
            'url_imagen' => '',
            'rol_id' => $role->id,
            'telefono' => '5512345678',
            'direccion' => '',
            'estado' => 'Activo',
        ]);
        $this->actingAs($admin, 'admin');

        Categoria::create(['nombre' => 'Agua purificada', 'estado' => true]);
        Presentacion::create(['nombre' => 'Garrafón de 20 litros', 'estado' => true]);
        Marca::create(['nombre' => 'Manantial', 'estado' => true]);

        $cliente = Cliente::create([
            'nombres' => 'María',
            'apellidos' => 'López',
            'correo' => 'maria@example.test',
            'contraseña' => Hash::make('Secreta123'),
            'telefono' => '5523456789',
            'estado' => true,
        ]);
        $metodo = MetodoPago::create([
            'nombre' => 'Efectivo al recibir',
            'estado' => true,
        ]);
        $pedido = Pedido::create([
            'cliente_id' => $cliente->id,
            'metodo_pago_id' => $metodo->id,
            'fecha' => '2026-10-29',
            'iva' => 0,
            'descuento' => 0,
            'total' => 125,
            'estado' => true,
        ]);
        Repartidor::create([
            'nombres' => 'Juan',
            'apellidos' => 'Pérez',
            'telefono' => '5534567890',
            'licencia' => 'LICENCIA-FORMS-1',
            'estado' => true,
        ]);
        Direccion::create([
            'cliente_id' => $cliente->id,
            'calle' => 'Casa',
            'numero' => '1',
            'colonia' => 'Zona Centro',
            'ciudad' => 'Ciudad de México',
            'codigo_postal' => '06000',
            'estado' => true,
        ]);
    }

    public function test_product_form_uses_multipart_uploads_and_water_catalog_options(): void
    {
        $apiUrl = rtrim((string) config('services.api_admin.url'), '/');
        Http::fake([
            $apiUrl . '/categorias' => Http::response(['data' => [
                ['id' => 1, 'nombre' => 'Agua purificada'],
            ]]),
            $apiUrl . '/presentaciones' => Http::response(['data' => [
                ['id' => 1, 'nombre' => 'Garrafón de 20 litros'],
            ]]),
            $apiUrl . '/marcas' => Http::response(['data' => [
                ['id' => 1, 'nombre' => 'Manantial'],
            ]]),
        ]);

        $this->withSession(['api_admin_token' => 'form-api-token'])
            ->get('/admin/productos/crear')
            ->assertOk()
            ->assertSee('method="POST"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('accept="image/*"', false)
            ->assertSee('Agua purificada')
            ->assertSee('Garrafón de 20 litros')
            ->assertSee('Manantial');
    }

    public function test_client_form_can_select_a_profile_image(): void
    {
        Http::fake(['*' => Http::response(['data' => []])]);

        $this->withSession(['api_admin_token' => 'form-api-token'])
            ->get('/admin/clientes/crear')
            ->assertOk()
            ->assertSee('method="POST"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="imagen"', false)
            ->assertSee('accept="image/*"', false);
    }

    public function test_orders_remain_read_and_delete_only(): void
    {
        $apiUrl = rtrim((string) config('services.api_admin.url'), '/');
        Http::fake([
            $apiUrl . '/pedidos' => Http::response(['data' => []]),
        ]);

        $this->withSession(['api_admin_token' => 'form-api-token'])
            ->get('/admin/pedidos')
            ->assertOk()
            ->assertDontSee('Registrar')
            ->assertDontSee('Editar');

        $this->get('/admin/pedidos/crear')->assertNotFound();
        $this->post('/api/pedidos')->assertMethodNotAllowed();
    }

    public function test_delivery_form_loads_related_choices_from_api(): void
    {
        $apiUrl = rtrim((string) config('services.api_admin.url'), '/');
        Http::fake([
            $apiUrl . '/pedidos' => Http::response([
                'data' => [Pedido::firstOrFail()->toArray()],
            ]),
            $apiUrl . '/repartidores' => Http::response([
                'data' => [Repartidor::firstOrFail()->toArray()],
            ]),
            $apiUrl . '/direcciones' => Http::response([
                'data' => [Direccion::firstOrFail()->toArray()],
            ]),
        ]);

        $this->withSession(['api_admin_token' => 'delivery-form-token'])
            ->get('/entregas/crear')
            ->assertOk()
            ->assertViewIs('admin.recursos.form')
            ->assertSee('Pedido #1')
            ->assertSee('Juan Pérez')
            ->assertSee('Casa 1, Zona Centro')
            ->assertSee('Activo')
            ->assertSee('Distribuidora · Administración')
            ->assertDontSee('Opción de ejemplo');

        foreach (['pedidos', 'repartidores', 'direcciones'] as $resource) {
            Http::assertSent(fn (\Illuminate\Http\Client\Request $request) =>
                $request->url() === $apiUrl . '/' . $resource
                && $request->method() === 'GET'
                && $request->hasHeader('Authorization', 'Bearer delivery-form-token')
            );
        }
    }

    public function test_product_edit_form_supports_image_files_and_selected_catalog_values(): void
    {
        $producto = Producto::create([
            'nombre' => 'Garrafón',
            'categoria_id' => Categoria::firstOrFail()->id,
            'presentacion_id' => Presentacion::firstOrFail()->id,
            'marca_id' => Marca::firstOrFail()->id,
            'precio' => 100,
            'estado' => true,
        ]);

        $apiUrl = rtrim((string) config('services.api_admin.url'), '/');
        Http::fake([
            $apiUrl . '/productos/' . $producto->id => Http::response([
                'data' => $producto->toArray(),
            ]),
            $apiUrl . '/categorias' => Http::response(['data' => Categoria::all()->toArray()]),
            $apiUrl . '/presentaciones' => Http::response(['data' => Presentacion::all()->toArray()]),
            $apiUrl . '/marcas' => Http::response(['data' => Marca::all()->toArray()]),
        ]);

        $this->withSession(['api_admin_token' => 'form-api-token'])
            ->get('/admin/productos/' . $producto->id . '/editar')
            ->assertOk()
            ->assertSee('method="POST"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="imagen_secundaria"', false)
            ->assertSee('accept="image/*"', false)
            ->assertSee('value="1" selected', false);
    }
}
