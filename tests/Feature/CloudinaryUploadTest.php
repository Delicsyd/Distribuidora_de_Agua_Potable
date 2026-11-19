<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CloudinaryUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->authenticateWebAdministrator();
    }

    public function test_product_and_customer_pages_use_the_api_backed_panel(): void
    {
        Http::fake(['*' => Http::response(['data' => []])]);

        $this->withSession(['api_admin_token' => 'panel-token'])
            ->get('/admin/productos')
            ->assertOk();
        $this->get('/admin/clientes')
            ->assertOk();

        Http::assertSent(fn (ClientRequest $request) =>
            str_ends_with($request->url(), '/productos')
            && $request->hasHeader('Authorization', 'Bearer panel-token')
        );
        Http::assertSent(fn (ClientRequest $request) =>
            str_ends_with($request->url(), '/clientes')
            && $request->hasHeader('Authorization', 'Bearer panel-token')
        );
    }

    public function test_product_image_is_sent_as_multipart_through_the_protected_api(): void
    {
        $imageUrl = 'https://res.cloudinary.com/example/image/upload/producto.png';
        Http::fake(function (ClientRequest $request) use ($imageUrl) {
            if ($request->method() === 'POST' && str_ends_with($request->url(), '/productos')) {
                return Http::response(['data' => ['id' => 17]], 201);
            }

            return Http::response(['data' => [[
                'id' => 17,
                'nombre' => 'Garrafón de agua',
                'imagen' => $imageUrl,
                'precio' => 100,
                'existencia' => 5,
                'estado' => true,
            ]]]);
        });

        $image = UploadedFile::fake()->createWithContent(
            'producto.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p6sAAAAASUVORK5CYII=')
        );

        $this->withSession(['api_admin_token' => 'product-upload-token'])
            ->post('/admin/productos', [
                'nombre' => 'Garrafón de agua',
                'precio' => 100,
                'imagen' => $image,
            ])
            ->assertRedirect(route('admin.productos.index'))
            ->assertSessionHas('success', 'Producto registrado correctamente.');

        $apiUrl = rtrim((string) config('services.api_admin.url'), '/');
        Http::assertSent(fn (ClientRequest $request) =>
            $request->url() === $apiUrl . '/productos'
            && $request->method() === 'POST'
            && $request->isMultipart()
            && $request->hasHeader('Authorization', 'Bearer product-upload-token')
            && str_contains($request->body(), 'name="imagen"')
        );

        $this->get('/admin/productos')
            ->assertOk()
            ->assertSee($imageUrl);
        $this->assertDatabaseCount('productos', 0);
    }
}
