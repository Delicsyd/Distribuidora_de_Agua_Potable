<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CustomerPaymentTest extends TestCase
{
    private const ROOT = 'http://127.0.0.1:8000/api/clientes/pedidos/8';
    private const TOKEN = 'fixture-payment-token';
    private const APPROVAL = 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER123';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.api.base_url' => 'http://127.0.0.1:8000/api', 'services.api.customer_base_url' => null]);
        Http::preventStrayRequests();
    }

    public function test_guest_cannot_access_payment_or_trigger_capture(): void
    {
        $this->get(route('cliente.payments.show', 8))->assertRedirect(route('cliente.login'));
        $this->post(route('cliente.payments.start', 8))->assertRedirect(route('cliente.login'));
        $this->post(route('cliente.payments.capture', 8))->assertRedirect(route('cliente.login'));
        Http::assertNothingSent();
    }

    public function test_payment_review_redirects_solely_to_sandbox_and_sends_bearer(): void
    {
        $this->authenticate();
        Http::fake([
            self::ROOT => Http::response(['data' => $this->order()]),
            self::ROOT.'/pago' => Http::response(['data' => null]),
            self::ROOT.'/pago/paypal' => Http::sequence()
                ->push(['data' => ['url_aprobacion' => self::APPROVAL]])
                ->push(['data' => ['url_aprobacion' => 'https://www.paypal.com/checkoutnow']]),
        ]);
        $this->get(route('cliente.payments.show', 8))->assertOk()->assertSee('Pendiente de pago')
            ->assertSee('115.20 MXN')->assertSee('Continuar a PayPal Sandbox')->assertDontSee(self::TOKEN);
        $this->post(route('cliente.payments.start', 8), ['importe' => 1])->assertRedirect(self::APPROVAL)
            ->assertSessionHas('api_customer_token', self::TOKEN)->assertSessionHas('cart', [4 => 2]);
        $this->post(route('cliente.payments.start', 8))->assertRedirect(route('cliente.payments.show', 8))
            ->assertSessionHas('error');
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->url() === self::ROOT.'/pago/paypal'
            && $r->hasHeader('Authorization', 'Bearer '.self::TOKEN) && $r->data() === []);
    }

    public function test_return_uses_local_post_and_only_verified_capture_shows_success(): void
    {
        $this->authenticate();
        Http::fake([
            self::ROOT => Http::response(['data' => $this->order()]),
            self::ROOT.'/pago' => Http::sequence()->push(['data' => $this->payment('pendiente')])
                ->push(['data' => $this->payment('pendiente')])->push(['data' => $this->payment('completado')]),
            self::ROOT.'/pago/paypal/capturar' => Http::sequence()->pushStatus(502)
                ->push(['data' => $this->payment('completado')]),
        ]);
        $this->get(route('cliente.payments.return', [8, 'token' => 'OTHER']))->assertOk()
            ->assertSee('El retorno no coincide')->assertDontSee('requestSubmit', false);
        $this->get(route('cliente.payments.return', [8, 'token' => 'ORDER123']))->assertOk()
            ->assertSee('requestSubmit', false)->assertSee('name="_token"', false)->assertDontSee('Pago completado correctamente');
        Http::assertNotSent(fn (Request $r) => $r->method() === 'POST');

        $this->post(route('cliente.payments.capture', 8))->assertRedirect(route('cliente.payments.show', 8))
            ->assertSessionHas('error')->assertSessionMissing('success');
        $this->post(route('cliente.payments.capture', 8))->assertRedirect(route('cliente.payments.show', 8))
            ->assertSessionHas('success', 'Pago completado correctamente.');
        $this->get(route('cliente.payments.show', 8))->assertOk()->assertSee('CAPTURE123')->assertSee('Pagado')
            ->assertDontSee('Continuar a PayPal Sandbox')->assertDontSee('Verificar pago');
    }

    public function test_cancelled_order_does_not_offer_payment_and_foreign_order_returns_404(): void
    {
        $this->authenticate();
        Http::fake([
            self::ROOT => Http::sequence()->push(['data' => $this->order('cancelado')])->pushStatus(404),
            self::ROOT.'/pago' => Http::response(['data' => $this->payment('cancelado')]),
        ]);
        $this->get(route('cliente.payments.show', 8))->assertOk()->assertDontSee('Continuar a PayPal Sandbox');
        $this->get(route('cliente.payments.show', 8))->assertNotFound();
        $this->get(route('cliente.payments.left', 8))->assertRedirect(route('cliente.payments.show', 8))
            ->assertSessionHas('status');
    }

    private function order(string $state = 'confirmado'): array
    {
        return ['id' => 8, 'estado_pedido' => $state, 'total' => '115.20', 'metodo_pago' => ['nombre' => 'Efectivo']];
    }

    private function payment(string $state): array
    {
        return ['pedido_id' => 8, 'estado' => $state, 'importe' => '115.20', 'moneda' => 'MXN', 'orden_paypal' => 'ORDER123',
            'transaccion' => $state === 'completado' ? 'CAPTURE123' : null, 'capturado_at' => '2026-12-01'];
    }

    private function authenticate(): void
    {
        $this->withSession(['api_customer_token' => self::TOKEN, 'api_customer_profile' => ['id' => 4, 'nombres' => 'Ana'],
            'cart' => [4 => 2]]);
    }
}
