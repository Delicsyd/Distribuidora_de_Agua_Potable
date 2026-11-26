<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\MetodoPago;
use App\Models\Pago;
use App\Models\Pedido;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerPaymentApiTest extends TestCase
{
    use RefreshDatabase;

    private const PAYPAL = 'https://api-m.sandbox.paypal.com';
    private const API = '/api/clientes/pedidos/';

    private Cliente $owner;
    private Pedido $order;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['services.paypal.mode' => 'sandbox', 'services.paypal.client_id' => 'sandbox-fixture',
            'services.paypal.client_secret' => 'sandbox-fixture-secret',
            'services.paypal.return_base_url' => 'http://127.0.0.1:8001']);
        $this->owner = $this->customer();
        $this->order = $this->owner->pedidos()->make([
            'metodo_pago_id' => MetodoPago::create(['nombre' => 'Efectivo'])->id,
            'fecha' => '2026-12-01', 'total' => '115.20',
        ]);
        $this->order->estado_pedido = Pedido::CONFIRMADO;
        $this->order->inventario_descontado_at = now();
        $this->order->save();
    }

    public function test_authentication_ownership_and_cancelled_orders(): void
    {
        $base = self::API.$this->order->id.'/pago';
        foreach ([['GET', ''], ['POST', '/paypal'], ['POST', '/paypal/capturar']] as [$method, $path]) {
            $this->json($method, $base.$path)->assertUnauthorized();
            $this->json($method, $base.$path, [], $this->bearer($this->customer()))->assertNotFound();
        }
        $this->postJson(self::API.'999/pago/paypal', [], $this->bearer())->assertNotFound();
        $this->order->estado_pedido = Pedido::CANCELADO;
        $this->order->save();
        $this->postJson($base.'/paypal', [], $this->bearer())->assertConflict();
        $this->assertDatabaseCount('pagos', 0);
        Http::assertNothingSent();
    }

    public function test_amount_is_server_owned_and_operations_are_idempotent(): void
    {
        $this->fakePayPal();
        $base = self::API.$this->order->id.'/pago';
        $this->postJson($base.'/paypal', ['total' => 1, 'moneda' => 'USD'], $this->bearer())
            ->assertOk()->assertJsonPath('data.pago.importe', '115.20')
            ->assertJsonPath('data.pago.estado', 'pendiente')->assertJsonMissingPath('data.pago.clave_creacion');
        $this->postJson($base.'/paypal', [], $this->bearer())->assertOk();
        $this->postJson($base.'/paypal/capturar', ['orden_paypal' => 'OTHER'], $this->bearer())
            ->assertOk()->assertJsonPath('data.transaccion', 'CAPTURE123')->assertJsonPath('data.estado', 'completado');
        $this->postJson($base.'/paypal/capturar', [], $this->bearer())->assertOk();
        $this->postJson($base.'/paypal', [], $this->bearer())->assertConflict();
        $this->getJson($base, $this->bearer())->assertOk()->assertJsonPath('data.moneda', 'MXN')
            ->assertJsonPath('data.orden_paypal', 'ORDER123')->assertJsonPath('data.transaccion', 'CAPTURE123');
        $this->getJson(self::API.$this->order->id, $this->bearer())->assertOk()->assertJsonPath('data.puede_cancelarse', false);
        $this->postJson(self::API.$this->order->id.'/cancelacion', [], $this->bearer())->assertConflict();
        $this->assertSame(Pedido::CONFIRMADO, $this->order->refresh()->estado_pedido);
        $this->assertDatabaseCount('pagos', 1);

        $payment = Pago::firstOrFail();
        $created = Http::recorded(fn (Request $r) => $r->method() === 'POST' && $r->url() === self::PAYPAL.'/v2/checkout/orders');
        $this->assertCount(1, $created);
        [$request] = $created->first();
        $this->assertSame(['currency_code' => 'MXN', 'value' => '115.20'], $request->data()['purchase_units'][0]['amount']);
        $this->assertTrue($request->hasHeader('PayPal-Request-Id', $payment->clave_creacion));
        $captures = Http::recorded(fn (Request $r) => str_ends_with($r->url(), '/capture'));
        $this->assertCount(1, $captures);
        $this->assertTrue($captures->first()[0]->hasHeader('PayPal-Request-Id', $payment->clave_captura));
    }

    public function test_unapproved_order_and_mismatched_amount_do_not_capture(): void
    {
        $this->fakePayPal([
            self::PAYPAL.'/v2/checkout/orders/ORDER123' => Http::sequence()
                ->push($this->remote('CREATED'))->push($this->remote('APPROVED', '99.00')),
        ]);
        $base = self::API.$this->order->id.'/pago';
        $this->postJson($base.'/paypal', [], $this->bearer())->assertOk();
        $this->postJson($base.'/paypal/capturar', [], $this->bearer())->assertOk()->assertJsonPath('data.estado', 'pendiente');
        $this->postJson($base.'/paypal/capturar', [], $this->bearer())->assertStatus(502);
        $this->assertNull(Pago::firstOrFail()->transaccion);
        Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), '/capture'));
    }

    public function test_lost_capture_response_is_reconciled_without_recapture(): void
    {
        $this->fakePayPal([
            self::PAYPAL.'/v2/checkout/orders/ORDER123' => Http::sequence()
                ->push($this->remote('APPROVED'))->push($this->remote('COMPLETED')),
            self::PAYPAL.'/v2/checkout/orders/ORDER123/capture' => Http::response(['details' => 'sandbox-fixture-secret'], 500),
        ]);
        $base = self::API.$this->order->id.'/pago';
        $this->postJson($base.'/paypal', [], $this->bearer())->assertOk();
        $this->postJson($base.'/paypal/capturar', [], $this->bearer())->assertStatus(502)
            ->assertDontSee('sandbox-fixture-secret');
        $this->assertDatabaseHas('pagos', ['estado' => Pago::CAPTURANDO, 'transaccion' => null]);
        $this->postJson($base.'/paypal/capturar', [], $this->bearer())->assertOk()
            ->assertJsonPath('data.estado', Pago::COMPLETADO)->assertJsonPath('data.transaccion', 'CAPTURE123');
        $this->assertCount(1, Http::recorded(fn (Request $r) => str_ends_with($r->url(), '/capture')));
    }

    public function test_declined_capture_does_not_mark_payment_as_completed(): void
    {
        $declined = $this->remote('COMPLETED');
        $declined['purchase_units'][0]['payments']['captures'][0]['status'] = 'DECLINED';
        $this->fakePayPal([self::PAYPAL.'/v2/checkout/orders/ORDER123/capture' => Http::response($declined)]);
        $base = self::API.$this->order->id.'/pago';
        $this->postJson($base.'/paypal', [], $this->bearer())->assertOk();
        $this->postJson($base.'/paypal/capturar', [], $this->bearer())->assertOk()
            ->assertJsonPath('data.estado', Pago::RECHAZADO)->assertJsonPath('data.transaccion', null);
        $this->assertSame(Pedido::CONFIRMADO, $this->order->refresh()->estado_pedido);
    }

    public function test_successful_remote_capture_can_recover_after_a_local_save_failure(): void
    {
        $this->fakePayPal([
            self::PAYPAL.'/v2/checkout/orders/ORDER123' => Http::sequence()
                ->push($this->remote('APPROVED'))->push($this->remote('COMPLETED')),
        ]);
        $base = self::API.$this->order->id.'/pago';
        $this->postJson($base.'/paypal', [], $this->bearer())->assertOk();
        $fail = true;
        Pago::updating(function (Pago $payment) use (&$fail) {
            if ($fail && $payment->estado === Pago::COMPLETADO) {
                throw new \RuntimeException('Simulated local write failure');
            }
        });
        $this->postJson($base.'/paypal/capturar', [], $this->bearer())->assertStatus(500);
        $this->assertDatabaseHas('pagos', ['estado' => Pago::CAPTURANDO, 'transaccion' => null]);
        $fail = false;
        $this->postJson($base.'/paypal/capturar', [], $this->bearer())->assertOk()
            ->assertJsonPath('data.transaccion', 'CAPTURE123');
        $this->assertCount(1, Http::recorded(fn (Request $r) => str_ends_with($r->url(), '/capture')));
    }

    public function test_failed_order_creation_retries_with_the_same_provider_key(): void
    {
        $this->fakePayPal([self::PAYPAL.'/v2/checkout/orders' => Http::sequence()
            ->push(['details' => 'sandbox-fixture-secret'], 503)
            ->push(['id' => 'ORDER123', 'links' => [['rel' => 'payer-action',
                'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER123']]], 201)]);
        $route = self::API.$this->order->id.'/pago/paypal';
        $this->postJson($route, [], $this->bearer())->assertStatus(502)->assertDontSee('sandbox-fixture-secret');
        $this->assertDatabaseHas('pagos', ['estado' => Pago::ERROR, 'orden_paypal' => null]);
        $this->postJson($route, [], $this->bearer())->assertOk()->assertJsonPath('data.pago.orden_paypal', 'ORDER123');
        $this->assertDatabaseCount('pagos', 1);
        $requests = Http::recorded(fn (Request $r) => $r->method() === 'POST' && $r->url() === self::PAYPAL.'/v2/checkout/orders');
        $this->assertCount(2, $requests);
        $this->assertSame($requests->first()[0]->header('PayPal-Request-Id'), $requests->last()[0]->header('PayPal-Request-Id'));
    }

    private function fakePayPal(array $overrides = []): void
    {
        Http::fake($overrides + [
            self::PAYPAL.'/v1/oauth2/token' => Http::response(['access_token' => 'sandbox-oauth-fixture']),
            self::PAYPAL.'/v2/checkout/orders' => Http::response([
                'id' => 'ORDER123', 'links' => [['rel' => 'payer-action', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER123']],
            ], 201),
            self::PAYPAL.'/v2/checkout/orders/ORDER123' => Http::response($this->remote('APPROVED')),
            self::PAYPAL.'/v2/checkout/orders/ORDER123/capture' => Http::response($this->remote('COMPLETED'), 201),
        ]);
    }

    private function remote(string $status, string $value = '115.20'): array
    {
        $amount = ['currency_code' => 'MXN', 'value' => $value];
        $unit = ['reference_id' => (string) $this->order->id, 'amount' => $amount];
        if ($status === 'COMPLETED') {
            $unit['payments']['captures'] = [['id' => 'CAPTURE123', 'status' => 'COMPLETED', 'amount' => $amount]];
        }

        return ['id' => 'ORDER123', 'status' => $status, 'purchase_units' => [$unit]];
    }

    private function customer(): Cliente
    {
        return Cliente::create(['nombres' => 'Ana', 'apellidos' => 'López',
            'correo' => Str::uuid().'@example.test', 'contraseña' => 'fixture', 'estado' => true]);
    }

    private function bearer(?Cliente $customer = null): array
    {
        Auth::forgetGuards();

        return ['Authorization' => 'Bearer '.($customer ?? $this->owner)->createToken('payment-test', ['customer'])->plainTextToken];
    }
}
