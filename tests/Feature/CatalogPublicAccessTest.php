<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Presentacion;
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CatalogPublicAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalog_api_returns_only_active_products_without_a_token(): void
    {
        $active = $this->createProduct('Producto visible', true);
        $this->createProduct('Producto oculto', false);

        $this->getJson('/api/catalogo/productos')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id)
            ->assertJsonPath('data.0.imagen', 'https://res.cloudinary.com/demo/visible.jpg');

        $this->getJson("/api/catalogo/productos/{$active->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $active->id);

        $this->getJson('/api/catalogo/productos/999999')
            ->assertNotFound();
    }

    public function test_public_web_catalog_uses_the_configured_api_and_persisted_image(): void
    {
        config(['services.api_admin.url' => 'http://127.0.0.1:8000/api']);
        Http::fake([
            'http://127.0.0.1:8000/api/catalogo/productos' => Http::response([
                'data' => [[
                    'id' => 7,
                    'nombre' => 'Agua almacenada',
                    'descripcion' => 'Agua purificada',
                    'precio' => '25.00',
                    'estado' => true,
                    'imagen' => 'https://res.cloudinary.com/demo/agua.jpg',
                    'imagen_secundaria' => null,
                    'imagen_terciaria' => null,
                ]],
            ]),
        ]);

        $this->get('/catalogo')
            ->assertOk()
            ->assertSee('Agua almacenada')
            ->assertSee('https://res.cloudinary.com/demo/agua.jpg');

        Http::assertSentCount(1);
    }

    public function test_catalog_reports_api_failure_as_service_unavailable(): void
    {
        config(['services.api_admin.url' => 'http://127.0.0.1:8000/api']);
        Http::fake([
            '*' => Http::response(['message' => 'Unavailable'], 500),
        ]);

        $this->get('/catalogo')
            ->assertStatus(503);
    }

    private function createProduct(string $name, bool $active): Producto
    {
        $category = Categoria::firstOrCreate(['nombre' => 'Catálogo'], ['estado' => true]);
        $presentation = Presentacion::firstOrCreate(['nombre' => 'Un litro'], ['estado' => true]);
        $brand = Marca::firstOrCreate(['nombre' => 'Fuente'], ['estado' => true]);

        return Producto::create([
            'nombre' => $name,
            'descripcion' => 'Agua purificada',
            'categoria_id' => $category->id,
            'presentacion_id' => $presentation->id,
            'marca_id' => $brand->id,
            'precio' => 25,
            'existencia' => 5,
            'descuento' => 0,
            'imagen' => 'https://res.cloudinary.com/demo/visible.jpg',
            'estado' => $active,
        ]);
    }
}
