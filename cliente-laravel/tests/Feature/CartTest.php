<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CartTest extends TestCase
{
    private const API = 'https://catalogo.example.test/api/catalogo/productos';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['services.api.base_url' => 'https://catalogo.example.test/api']);
        Http::preventStrayRequests();
    }

    public function test_empty_cart_uses_the_shared_layout_without_querying_products(): void
    {
        Http::fake();

        $this->get(route('cart.index'))->assertOk()
            ->assertViewIs('cart.index')
            ->assertSee('Carrito de compras')
            ->assertSee(route('catalog.index'), false);

        $this->assertNull(config('database.default'));
        $this->assertSame([], config('database.connections'));
        Http::assertNothingSent();
    }

    public function test_adds_and_combines_products_and_displays_current_prices_and_unit_count(): void
    {
        Http::fake([
            self::API.'/2' => Http::response(['data' => $this->product(2, '19.50')]),
            self::API.'/3' => Http::response(['data' => $this->product(3, '10.50')]),
            self::API => Http::response(['data' => [$this->product(2, '20.25'), $this->product(3, '10.50')]]),
        ]);

        $this->post(route('cart.store', 2), ['quantity' => 2, 'precio' => '0.01'])
            ->assertRedirect()->assertSessionHas('cart', [2 => 2]);
        $this->post(route('cart.store', 2), ['quantity' => 1])
            ->assertRedirect()->assertSessionHas('cart', [2 => 3]);
        $this->post(route('cart.store', 3), ['quantity' => 1])
            ->assertRedirect()->assertSessionHas('cart', [2 => 3, 3 => 1]);

        $this->get(route('home'))->assertOk()
            ->assertSee(route('cart.index'))
            ->assertSee('data-cart-count>4</span>', false);
        $this->get(route('cart.index'))->assertOk()
            ->assertViewHas('totalUnits', 4)
            ->assertViewHas('total', 7125)
            ->assertViewHas('items', fn (array $items) => $items[0]['subtotal'] === 6075)
            ->assertSee('Agua 2')->assertSee('Agua 3')
            ->assertSee('20.25')->assertSee('60.75')->assertSee('71.25');

        foreach (Http::recorded() as [$request]) {
            $this->assertSame('GET', $request->method());
            $this->assertFalse($request->hasHeader('Authorization'));
        }
    }

    public function test_updates_quantities_and_rejects_invalid_quantities_and_insufficient_stock(): void
    {
        Http::fake([
            self::API.'/2' => Http::response(['data' => $this->product(2)]),
            self::API => Http::response(['data' => [$this->product(2)]]),
        ]);
        $this->withSession(['cart' => [2 => 2]]);

        foreach ([0, -1, 1.5, 99] as $quantity) {
            $this->from(route('cart.index'))->patch(route('cart.update', 2), ['quantity' => $quantity])
                ->assertSessionHasErrors('quantity')->assertSessionHas('cart', [2 => 2]);
        }

        $this->post(route('cart.store', 2), ['quantity' => 4])
            ->assertSessionHasErrors('quantity')->assertSessionHas('cart', [2 => 2]);
        $this->patch(route('cart.update', 2), ['quantity' => 5])
            ->assertRedirect()->assertSessionHas('cart', [2 => 5]);
        $this->get(route('cart.index'))->assertOk()->assertViewHas('total', 10000);
        $this->patch(route('cart.update', 3), ['quantity' => 1])
            ->assertRedirect()->assertSessionHas('cart', [2 => 5]);
        $this->post('/carrito/productos/no-valido', ['quantity' => 1])->assertNotFound();
    }

    public function test_removes_one_item_and_clears_only_the_cart_session_key(): void
    {
        Http::fake();
        $this->withSession(['cart' => [2 => 2, 3 => 1], 'api_admin_token' => 'test-session-marker']);

        $this->delete(route('cart.remove', 2))->assertRedirect()
            ->assertSessionHas('cart', [3 => 1]);
        $this->delete(route('cart.remove', 9))->assertRedirect()
            ->assertSessionHas('cart', [3 => 1]);
        $this->post(route('cart.clear'))->assertRedirect()
            ->assertSessionMissing('cart')
            ->assertSessionHas('api_admin_token', 'test-session-marker');
        $this->get(route('cart.index'))->assertOk()->assertSee('data-cart-count>0</span>', false);
        Http::assertNothingSent();
    }

    public function test_missing_inactive_and_out_of_stock_products_cannot_be_added(): void
    {
        Http::fake([
            self::API.'/2' => Http::response([], 404),
            self::API.'/4' => Http::response(['data' => array_replace($this->product(4), ['estado' => false])]),
            self::API.'/5' => Http::response(['data' => array_replace($this->product(5), ['existencia' => 0])]),
            self::API => Http::response(['data' => [$this->product(3), array_replace($this->product(4), ['estado' => false])]]),
        ]);

        foreach ([2, 4, 5] as $id) {
            $this->post(route('cart.store', $id), ['quantity' => 1])
                ->assertRedirect()->assertSessionHasErrors()->assertSessionMissing('cart');
        }
        $this->withSession(['cart' => [2 => 1, 3 => 1, 4 => 1]])->get(route('cart.index'))->assertOk()
            ->assertViewHas('total', null)
            ->assertViewHas('items', fn (array $items) => $items[0]['product'] === null && $items[2]['product'] === null);
        $this->delete(route('cart.remove', 2))->assertSessionHas('cart', [3 => 1, 4 => 1]);
    }

    public function test_preserves_session_and_withholds_total_when_api_fails_or_returns_invalid_json(): void
    {
        Http::fake([
            self::API.'/2' => Http::failedConnection(),
            self::API.'/3' => Http::response('{invalid', 200, ['Content-Type' => 'application/json']),
            self::API => Http::failedConnection(),
        ]);
        $this->withSession(['cart' => [2 => 2, 3 => 1]]);

        $this->get(route('cart.index'))->assertOk()->assertViewHas('total', null)
            ->assertViewHas('apiUnavailable', true)->assertSessionHas('cart', [2 => 2, 3 => 1]);
        $this->patch(route('cart.update', 2), ['quantity' => 1])
            ->assertSessionHasErrors()->assertSessionHas('cart', [2 => 2, 3 => 1]);
        $this->post(route('cart.store', 3), ['quantity' => 1])
            ->assertSessionHasErrors()->assertSessionHas('cart', [2 => 2, 3 => 1]);
    }

    private function product(int $id, string $price = '20.00'): array
    {
        return [
            'id' => $id,
            'nombre' => 'Agua '.$id,
            'descripcion' => 'Presentación de prueba.',
            'precio' => $price,
            'existencia' => 5,
            'estado' => true,
            'imagen' => 'https://images.example.test/agua.png',
        ];
    }
}
