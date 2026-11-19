<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublicCatalogTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_informational_pages_use_the_public_layout(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewIs('pages.home')
            ->assertSee('Agua para acompañar cada día');

        $this->get('/nosotros')
            ->assertOk()
            ->assertViewIs('pages.about')
            ->assertSee('Sobre nosotros');

        $this->get('/contacto')
            ->assertOk()
            ->assertViewIs('pages.contact')
            ->assertSee('Contacto');
    }

    public function test_catalog_lists_products_from_the_public_api_without_authentication(): void
    {
        $apiUrl = rtrim((string) config('services.api.base_url'), '/').'/catalogo/productos';
        Http::fake([
            $apiUrl => Http::response(['data' => [[
                'id' => 12,
                'nombre' => 'Agua purificada',
                'descripcion' => 'Presentación familiar.',
                'precio' => '35.00',
                'existencia' => 4,
                'imagen' => 'https://images.example.test/agua.png',
                'imagen_secundaria' => 'https://images.example.test/agua-2.png',
                'imagen_terciaria' => 'https://images.example.test/agua-3.png',
                'estado' => true,
            ]]]),
        ]);

        $this->get('/catalogo')
            ->assertOk()
            ->assertViewIs('catalog.index')
            ->assertSee('Agua purificada')
            ->assertSee('Presentación familiar.')
            ->assertSee('$35.00')
            ->assertSee('Disponible')
            ->assertSee(route('catalog.show', 12))
            ->assertSee('src="https://images.example.test/agua.png"', false)
            ->assertSee('src="https://images.example.test/agua-2.png"', false)
            ->assertSee('src="https://images.example.test/agua-3.png"', false);

        Http::assertSent(fn (ClientRequest $request) =>
            $request->method() === 'GET'
            && $request->url() === $apiUrl
            && !$request->hasHeader('Authorization')
        );
    }

    public function test_product_detail_uses_the_public_api_endpoint(): void
    {
        $apiUrl = rtrim((string) config('services.api.base_url'), '/').'/catalogo/productos/12';
        Http::fake([
            $apiUrl => Http::response(['data' => [
                'id' => 12,
                'nombre' => 'Agua purificada',
                'descripcion' => 'Agua para consumo.',
                'precio' => '35.00',
                'existencia' => 4,
                'imagen' => 'https://images.example.test/agua.png',
                'imagen_secundaria' => 'https://images.example.test/agua-2.png',
                'imagen_terciaria' => 'https://images.example.test/agua-3.png',
            ]]),
        ]);

        $this->get('/catalogo/12')
            ->assertOk()
            ->assertViewIs('catalog.show')
            ->assertSee('Agua purificada')
            ->assertSee('Agua para consumo.')
            ->assertSee('4 unidades')
            ->assertSee('src="https://images.example.test/agua.png"', false)
            ->assertSee('src="https://images.example.test/agua-2.png"', false)
            ->assertSee('src="https://images.example.test/agua-3.png"', false)
            ->assertSee('Volver al catálogo');

        Http::assertSent(fn (ClientRequest $request) =>
            $request->method() === 'GET'
            && $request->url() === $apiUrl
            && !$request->hasHeader('Authorization')
        );
    }

    public function test_missing_product_returns_not_found(): void
    {
        $apiUrl = rtrim((string) config('services.api.base_url'), '/').'/catalogo/productos/999';
        Http::fake([$apiUrl => Http::response(['message' => 'Producto no encontrado.'], 404)]);

        $this->get('/catalogo/999')
            ->assertNotFound()
            ->assertViewIs('catalog.not-found')
            ->assertSee('Producto no encontrado')
            ->assertSee(route('catalog.index'));
    }

    public function test_empty_catalog_is_distinct_from_an_invalid_api_response(): void
    {
        $apiUrl = rtrim((string) config('services.api.base_url'), '/').'/catalogo/productos';
        Http::fake([
            $apiUrl => Http::sequence()
                ->push(['data' => []])
                ->push('{"data":{}}')
                ->push('invalid JSON')
                ->pushStatus(500),
        ]);

        $this->get('/catalogo')->assertOk()->assertSee('No hay productos disponibles');

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->get('/catalogo')
                ->assertStatus(502)
                ->assertViewIs('catalog.unavailable');
        }
    }

    public function test_missing_and_legacy_sample_images_have_visible_placeholders(): void
    {
        $apiUrl = rtrim((string) config('services.api.base_url'), '/').'/catalogo/productos';
        $product = [
            'id' => 6,
            'nombre' => 'Agua purificada',
            'precio' => '35.00',
            'existencia' => 4,
            'imagen' => 'https://example.com/agua-actualizada.jpg',
            'imagen_secundaria' => null,
            'imagen_terciaria' => 'https://images.example.test/agua-3.png',
        ];
        Http::fake([
            $apiUrl => Http::response(['data' => [$product]]),
            $apiUrl.'/6' => Http::response(['data' => $product]),
        ]);

        $this->get('/catalogo')
            ->assertOk()
            ->assertSee('class="image-placeholder" data-product-image-fallback', false)
            ->assertDontSee($product['imagen']);

        $this->get('/catalogo/6')
            ->assertOk()
            ->assertSee('Imagen principal no disponible')
            ->assertSee('Imagen secundaria no disponible')
            ->assertSee('class="product-gallery-placeholder d-none" data-product-image-fallback', false)
            ->assertSee('data-product-image src="'.$product['imagen_terciaria'].'"', false)
            ->assertDontSee($product['imagen']);

        Http::assertSentCount(2);
    }

    public function test_catalog_connection_failure_is_reported_as_unavailable(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection refused.'));

        $this->get('/catalogo')
            ->assertStatus(503)
            ->assertViewIs('catalog.unavailable')
            ->assertSee('No pudimos cargar el catálogo');
    }
}
