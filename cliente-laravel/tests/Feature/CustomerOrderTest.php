<?php

namespace Tests\Feature;

use App\Http\Middleware\RequireCustomerToken;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerOrderTest extends TestCase
{
    private const API = 'http://127.0.0.1:8000/api';
    private const TOKEN = 'orders-test-token';
    private const CART = [12 => 2];

    private function attemptKey(): string
    {
        return 'customer_checkout.'.hash('sha256', '4');
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.api.base_url' => self::API, 'services.api.customer_base_url' => null]);
        Http::preventStrayRequests();
    }

    public function test_order_routes_require_session_and_have_web_protection(): void
    {
        foreach ([
            ['GET', 'confirm', []], ['POST', 'store', []], ['GET', 'index', []],
            ['GET', 'show', [8]], ['POST', 'cancel', [8]],
        ] as [$verb, $suffix, $parameters]) {
            $name = 'cliente.orders.'.$suffix;
            $route = app('router')->getRoutes()->getByName($name);
            $this->assertContains('web', $route->gatherMiddleware());
            $this->assertContains(RequireCustomerToken::class, $route->gatherMiddleware());
            $this->call($verb, route($name, $parameters))->assertRedirect(route('cliente.login'));
        }

        $this->assertGreaterThan(0, app('router')->getRoutes()->getByName('cliente.orders.store')->locksFor());
        $this->get('/cliente/pedidos/abc')->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_confirmation_shows_products_discount_and_payment_methods_without_exposing_bearer(): void
    {
        $this->authenticate();
        Http::fake($this->quoteResponses());

        $this->get(route('cliente.orders.confirm'))->assertOk()->assertSee('Botella de agua')
            ->assertSee('Efectivo')->assertSee('18.08 MXN')->assertSee('2.02 MXN')
            ->assertSee('10.00%')->assertSee('name="_token"', false)->assertDontSee(self::TOKEN)
            ->assertSee('https://images.example.test/agua.png', false)->assertSee('button.disabled = true', false);
        $this->assertTrue(Str::isUuid(session($this->attemptKey().'.key')));
        Http::assertSent(fn (Request $req) => $req->url() === self::API.'/clientes/metodos-pago'
            && $req->hasHeader('Authorization', 'Bearer '.self::TOKEN));
    }

    public function test_success_clears_cart_and_duplicate_form_does_not_contact_api_again(): void
    {
        $this->authenticate();
        Http::fake($this->quoteResponses() + [self::API.'/clientes/pedidos' => Http::response(['data' => $this->order()], 201)]);
        $key = $this->confirm();

        $this->post(route('cliente.orders.store'), [
            'intento' => $key, 'metodo_pago_id' => 3, 'cliente_id' => 999,
            'productos' => [], 'total' => 1,
        ])->assertRedirect(route('cliente.orders.show', 8))->assertSessionMissing('cart');
        $this->post(route('cliente.orders.store'), ['intento' => $key, 'metodo_pago_id' => 3])
            ->assertRedirect(route('cliente.orders.index'));
        $requests = Http::recorded(fn (Request $request) => $request->method() === 'POST');
        $this->assertCount(1, $requests);
        [$request] = $requests->first();
        $this->assertTrue($request->hasHeader('Idempotency-Key', $key));
        $this->assertTrue($request->hasHeader('Authorization', 'Bearer '.self::TOKEN));
        $this->assertSame(['metodo_pago_id' => 3, 'productos' => [['producto_id' => 12, 'cantidad' => 2]]], $request->data());
    }

    public function test_uncertain_response_keeps_cart_and_reuses_original_key_and_payload(): void
    {
        $this->authenticate();
        Http::fake($this->quoteResponses() + [
            self::API.'/clientes/pedidos' => Http::sequence()
                ->pushStatus(503)->push(['unexpected' => true], 200)->push(['data' => $this->order()], 200),
        ]);
        $key = $this->confirm();
        $form = ['intento' => $key, 'metodo_pago_id' => 3];

        $this->post(route('cliente.orders.store'), $form)->assertRedirect(route('cliente.orders.confirm'))
            ->assertSessionHas('cart', self::CART)->assertSessionHas($this->attemptKey().'.key', $key);
        $this->get(route('cliente.orders.confirm'))->assertOk()->assertSee('Reintentar confirmación');
        $this->post(route('cliente.orders.store'), ['intento' => $key, 'metodo_pago_id' => 99])
            ->assertRedirect(route('cliente.orders.confirm'))->assertSessionHas('cart', self::CART);
        $this->post(route('cliente.orders.store'), $form)->assertRedirect(route('cliente.orders.show', 8))
            ->assertSessionMissing('cart');
        $posts = Http::recorded(fn (Request $request) => $request->method() === 'POST');
        $this->assertCount(3, $posts);
        foreach ($posts as [$request]) {
            $this->assertTrue($request->hasHeader('Idempotency-Key', $key));
            $this->assertSame(3, $request->data()['metodo_pago_id']);
        }
    }

    public function test_stock_conflict_preserves_cart_and_communicates_the_api_reason(): void
    {
        $this->authenticate();
        Http::fake($this->quoteResponses() + [
            self::API.'/clientes/pedidos' => Http::response(['code' => 'insufficient_stock', 'message' => 'No hay existencias suficientes.'], 409),
        ]);
        $key = $this->confirm();
        $this->post(route('cliente.orders.store'), ['intento' => $key, 'metodo_pago_id' => 3])
            ->assertRedirect(route('cliente.orders.confirm'))->assertSessionHas('cart', self::CART)
            ->assertSessionHas('error', 'No hay existencias suficientes.')->assertSessionMissing($this->attemptKey());
    }

    public function test_interrupted_request_recovers_persisted_payload_even_after_cart_changes(): void
    {
        $this->authenticate();
        $calls = 0;
        $key = null;
        Http::fake($this->quoteResponses() + [self::API.'/clientes/pedidos' => function (Request $request) use (&$calls, &$key) {
            $calls++;
            $stored = clone session()->driver();
            $stored->flush();
            $stored->start();
            $this->assertSame([
                'key' => $key, 'state' => 'pending', 'cart' => self::CART, 'payment' => 3,
            ], $stored->get($this->attemptKey()));
            $this->assertTrue($request->hasHeader('Idempotency-Key', $key));
            $this->assertSame(['metodo_pago_id' => 3, 'productos' => [['producto_id' => 12, 'cantidad' => 2]]], $request->data());
            if ($calls === 1) {
                // The remote response never reaches the controller.
                throw new \RuntimeException('Interrupted after registration');
            }

            return Http::response(['data' => $this->order()], 200);
        }]);
        $key = $this->confirm();
        $this->withoutExceptionHandling();
        try {
            $this->post(route('cliente.orders.store'), ['intento' => $key, 'metodo_pago_id' => 3]);
            $this->fail('Expected an interrupted request');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Interrupted after registration', $exception->getMessage());
        }
        $this->withExceptionHandling();

        $this->withSession(['cart' => [12 => 3]]);
        $this->get(route('cliente.orders.confirm'))->assertOk()->assertSee('cantidades originales')
            ->assertSessionHas($this->attemptKey().'.key', $key);
        $this->post(route('cliente.orders.store'), ['intento' => (string) Str::uuid(), 'metodo_pago_id' => 99])
            ->assertRedirect(route('cliente.orders.index'));
        $this->post(route('cliente.orders.store'), ['intento' => $key, 'metodo_pago_id' => 99])
            ->assertRedirect(route('cliente.orders.show', 8))->assertSessionHas('cart', [12 => 3]);
        $this->assertSame(2, $calls);
    }

    public function test_incomplete_order_and_coded_conflict_preserve_attempt_and_cart(): void
    {
        $this->authenticate();
        Http::fake($this->quoteResponses() + [self::API.'/clientes/pedidos' => Http::sequence()
            ->push(['data' => ['id' => 8]], 201)
            ->push(['data' => array_replace($this->order(), ['cliente_id' => 99])], 201)
            ->push(['code' => 'idempotency_conflict', 'message' => 'Mensaje distinto'], 409)]);
        $key = $this->confirm();
        $form = ['intento' => $key, 'metodo_pago_id' => 3];

        $this->post(route('cliente.orders.store'), $form)->assertRedirect(route('cliente.orders.confirm'))
            ->assertSessionHas('cart', self::CART)->assertSessionHas($this->attemptKey().'.key', $key);
        $this->post(route('cliente.orders.store'), $form)->assertRedirect(route('cliente.orders.confirm'))
            ->assertSessionHas('cart', self::CART)->assertSessionHas($this->attemptKey().'.state', 'pending');
        $this->post(route('cliente.orders.store'), $form)->assertRedirect(route('cliente.orders.confirm'))
            ->assertSessionHas('cart', self::CART)->assertSessionHas($this->attemptKey().'.state', 'conflict');
        $this->get(route('cliente.orders.confirm'))->assertOk()->assertSee('Consultar Mis pedidos')
            ->assertDontSee('Reintentar confirmación')->assertSessionHas($this->attemptKey().'.key', $key);
    }

    public function test_uuid_and_api_validation_errors_are_shown_by_field(): void
    {
        $this->authenticate();
        Http::fake($this->quoteResponses() + [self::API.'/clientes/pedidos' => Http::response([
            'errors' => ['metodo_pago_id' => ['El método elegido dejó de estar activo.']],
        ], 422)]);
        $key = $this->confirm();
        $this->from(route('cliente.orders.confirm'))->post(route('cliente.orders.store'), ['intento' => 'no-es-uuid'])
            ->assertSessionHasErrors('intento');
        $this->post(route('cliente.orders.store'), ['intento' => $key, 'metodo_pago_id' => 3])
            ->assertRedirect(route('cliente.orders.confirm'))->assertSessionHasErrors('metodo_pago_id')
            ->assertSessionHas('cart', self::CART);
        $this->get(route('cliente.orders.confirm'))->assertOk()->assertSee('El método elegido dejó de estar activo.');
    }

    public function test_delivery_hides_cancel_action_and_order_ids_are_canonical(): void
    {
        $this->authenticate();
        $order = array_replace($this->order(), [
            'puede_cancelarse' => false, 'motivo_no_cancelable' => 'El pedido ya tiene una entrega asignada.',
        ]);
        Http::fake([self::API.'/clientes/pedidos/8' => Http::response(['data' => $order])]);

        $this->get(route('cliente.orders.show', '008'))->assertOk()->assertSee('Pedido #8')
            ->assertSee('El pedido ya tiene una entrega asignada.')->assertDontSee('Cancelar pedido');
        Http::assertSentCount(1);
    }

    public function test_forbidden_keeps_session_and_unauthorized_requires_login(): void
    {
        $this->authenticate();
        Http::fake([self::API.'/clientes/metodos-pago' => Http::sequence()->pushStatus(403)->pushStatus(401)]);
        $this->get(route('cliente.orders.confirm'))->assertRedirect(route('cart.index'))
            ->assertSessionHas('api_customer_token', self::TOKEN);
        $this->get(route('cliente.orders.confirm'))->assertRedirect(route('cliente.login'))
            ->assertSessionMissing('api_customer_token')->assertSessionHas('cart', self::CART);
    }

    public function test_history_and_detail_use_bearer_and_api_ownership(): void
    {
        $this->authenticate();
        Http::fake([
            self::API.'/clientes/pedidos?page=2' => Http::response(['data' => [$this->order()], 'last_page' => 3]),
            self::API.'/clientes/pedidos/8' => Http::response(['data' => $this->order()]),
            self::API.'/clientes/pedidos/99' => Http::response([], 404),
        ]);
        $this->get(route('cliente.orders.index', ['page' => 2]))->assertOk()->assertSee('Mis pedidos')
            ->assertSee('#8')->assertSee('Efectivo')->assertSee('Página 2 de 3')->assertSee('Siguiente');
        $this->get(route('cliente.orders.show', 8))->assertOk()->assertSee('Botella de agua')
            ->assertSee('18.08 MXN')->assertSee('Confirmado')->assertSee('Cancelar pedido')
            ->assertSee('name="_token"', false)->assertDontSee(self::TOKEN);
        $this->get(route('cliente.orders.show', 99))->assertNotFound();
        Http::assertSentCount(3);
        foreach (Http::recorded() as [$request]) {
            $this->assertTrue($request->hasHeader('Authorization', 'Bearer '.self::TOKEN));
        }
    }

    public function test_cancellation_displays_api_result_and_preserves_cart(): void
    {
        $this->authenticate();
        $cancelled = array_replace($this->order(), ['estado_pedido' => 'cancelado', 'puede_cancelarse' => false]);
        Http::fake([
            self::API.'/clientes/pedidos/8/cancelacion' => Http::sequence()
                ->push(['message' => 'Este pedido no se puede cancelar.'], 409)->push(['data' => $cancelled]),
            self::API.'/clientes/pedidos/8' => Http::response(['data' => $cancelled]),
        ]);

        $this->post(route('cliente.orders.cancel', 8))->assertRedirect(route('cliente.orders.show', 8))
            ->assertSessionHas('cart', self::CART)->assertSessionHas('error', 'Este pedido no se puede cancelar.');
        $this->post(route('cliente.orders.cancel', 8))->assertRedirect(route('cliente.orders.show', 8))
            ->assertSessionHas('cart', self::CART)->assertSessionHas('success', 'El pedido se canceló.');
        $this->get(route('cliente.orders.show', 8))->assertOk()->assertSee('Cancelado')->assertDontSee('Cancelar pedido');
        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === self::API.'/clientes/pedidos/8/cancelacion'
            && $request->hasHeader('Authorization', 'Bearer '.self::TOKEN));
    }

    private function authenticate(): void
    {
        $this->withSession(['cart' => self::CART, 'api_customer_token' => self::TOKEN,
            'api_customer_profile' => ['id' => 4, 'nombres' => 'Ana']]);
    }

    private function confirm(): string
    {
        $this->get(route('cliente.orders.confirm'))->assertOk();

        return session($this->attemptKey().'.key');
    }

    private function quoteResponses(): array
    {
        return [
            self::API.'/clientes/metodos-pago' => Http::response(['data' => [['id' => 3, 'nombre' => 'Efectivo']]]),
            self::API.'/catalogo/productos' => Http::response(['data' => [[
                'id' => 12, 'nombre' => 'Botella de agua', 'precio' => '10.05', 'descuento' => '10.00',
                'existencia' => 5, 'estado' => true, 'imagen' => 'https://images.example.test/agua.png',
            ]]]),
        ];
    }

    private function order(): array
    {
        return [
            'id' => 8, 'cliente_id' => 4, 'metodo_pago_id' => 3, 'fecha' => '2026-11-25', 'estado_pedido' => 'confirmado',
            'puede_cancelarse' => true, 'motivo_no_cancelable' => null,
            'inventario_descontado_at' => '2026-11-25T19:00:00Z', 'descuento' => '2.02', 'total' => '18.08',
            'metodo_pago' => ['id' => 3, 'nombre' => 'Efectivo'],
            'productos_pedido' => [[
                'producto_id' => 12, 'cantidad' => 2, 'precio' => '10.05', 'descuento' => '10.00',
                'producto' => ['id' => 12, 'nombre' => 'Botella de agua'],
            ]],
        ];
    }
}
