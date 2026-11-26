<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Direccion;
use App\Models\Marca;
use App\Models\MetodoPago;
use App\Models\Pedido;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Models\Repartidor;
use App\Services\CloudinaryImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerOrderApiTest extends TestCase
{
    use RefreshDatabase;

    private const ORDERS = '/api/clientes/pedidos';

    private Producto $product;

    private MetodoPago $payment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->product = Producto::create([
            'nombre' => 'Agua', 'precio' => '10.05', 'descuento' => '10.00', 'existencia' => 3,
            'categoria_id' => Categoria::create(['nombre' => 'Agua'])->id,
            'marca_id' => Marca::create(['nombre' => 'Marca'])->id,
            'presentacion_id' => Presentacion::create(['nombre' => 'Botella'])->id,
        ]);
        $this->payment = MetodoPago::create(['nombre' => 'Efectivo']);
    }

    public function test_checkout_uses_owner_and_current_prices_and_decrements_stock_exactly_once(): void
    {
        $customer = $this->customer();
        $other = $this->customer();
        $key = (string) Str::uuid();
        $payload = $this->payload(2) + ['cliente_id' => $other->id, 'total' => 0];
        $response = $this->requestOrder($customer, $payload, $key)->assertCreated()
            ->assertJsonPath('data.cliente_id', $customer->id)
            ->assertJsonPath('data.estado_pedido', Pedido::CONFIRMADO)
            ->assertJsonMissingPath('data.clave_idempotencia');
        $this->assertEquals(18.08, $response->json('data.total'));
        $this->assertEquals(2.02, $response->json('data.descuento'));
        $this->assertDatabaseHas('productos_pedido', [
            'pedido_id' => $response->json('data.id'), 'precio' => 10.05, 'descuento' => 10, 'cantidad' => 2,
        ]);
        $this->assertSame(1, $this->product->refresh()->existencia);

        $this->product->update(['precio' => '99.00']);
        $this->requestOrder($customer, $payload, $key)->assertOk()->assertJsonPath('data.id', $response->json('data.id'));
        $this->requestOrder($customer, $this->payload(1), $key)->assertConflict()->assertJsonPath('code', 'idempotency_conflict');
        $this->assertDatabaseCount('pedidos', 1);
        $this->assertSame(1, $this->product->refresh()->existencia);
    }

    public function test_rejects_invalid_items_payment_and_insufficient_stock_without_writing(): void
    {
        $customer = $this->customer();
        $this->requestOrder($customer, $this->payload(4))->assertConflict()->assertJsonPath('code', 'insufficient_stock');
        $this->requestOrder($customer, $this->payload(0))->assertUnprocessable();
        $payload = $this->payload(1);
        $this->requestOrder($customer, array_replace($payload, ['productos' => []]))->assertUnprocessable();
        $payload['productos'][] = $payload['productos'][0];
        $this->requestOrder($customer, $payload)->assertUnprocessable();
        $this->payment->update(['estado' => false]);
        $this->requestOrder($customer, $this->payload(1))->assertUnprocessable();
        $this->assertDatabaseCount('pedidos', 0);
        $this->assertDatabaseCount('productos_pedido', 0);
        $this->assertSame(3, $this->product->refresh()->existencia);
    }

    public function test_history_detail_and_cancellation_are_scoped_to_the_token_owner(): void
    {
        $customer = $this->customer();
        $other = $this->customer();
        $id = $this->requestOrder($customer, $this->payload(1))->assertCreated()->json('data.id');
        $otherId = $this->requestOrder($other, $this->payload(1))->assertCreated()->json('data.id');

        $this->getJson(self::ORDERS, $this->bearer($customer))->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $id);
        $this->getJson(self::ORDERS.'/'.$id, $this->bearer($customer))->assertOk()->assertJsonPath('data.id', $id);
        $this->getJson(self::ORDERS.'/'.$otherId, $this->bearer($customer))->assertNotFound();
        $this->postJson(self::ORDERS.'/'.$otherId.'/cancelacion', [], $this->bearer($customer))->assertNotFound();

        foreach (range(1, 2) as $attempt) {
            $this->postJson(self::ORDERS.'/'.$id.'/cancelacion', [], $this->bearer($customer))
                ->assertOk()->assertJsonPath('data.estado_pedido', Pedido::CANCELADO);
            $this->assertSame(2, $this->product->refresh()->existencia);
        }

        $this->assertNotNull(Pedido::findOrFail($id)->inventario_devuelto_at);
    }

    public function test_all_endpoints_require_customer_bearer_and_only_active_payment_methods_are_listed(): void
    {
        foreach ([
            ['POST', self::ORDERS], ['GET', self::ORDERS], ['GET', self::ORDERS.'/1'],
            ['POST', self::ORDERS.'/1/cancelacion'], ['GET', '/api/clientes/metodos-pago'],
        ] as [$method, $uri]) {
            $this->json($method, $uri)->assertUnauthorized();
            $this->json($method, $uri, [], ['Authorization' => 'Bearer invalid'])->assertUnauthorized();
        }

        MetodoPago::create(['nombre' => 'Oculto', 'estado' => false]);
        $this->getJson('/api/clientes/metodos-pago', $this->bearer($this->customer()))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->payment->id);
    }

    public function test_admin_preserves_legacy_writes_but_cannot_modify_checkout_lines_or_assign_cancelled_orders(): void
    {
        $customer = $this->customer();
        $order = Pedido::findOrFail($this->requestOrder($customer, $this->payload(1))->assertCreated()->json('data.id'));
        $line = $order->productosPedido()->firstOrFail();
        $legacy = $customer->pedidos()->create(['metodo_pago_id' => $this->payment->id, 'fecha' => today(), 'total' => 10]);
        $admin = $this->adminToken();
        $adminHeaders = fn () => $this->tokenHeaders($admin);
        $payload = ['producto_id' => $this->product->id, 'cantidad' => 1, 'precio' => 10];
        $legacyLine = $this->postJson('/api/productos-pedido', $payload + ['pedido_id' => $legacy->id], $adminHeaders())
            ->assertCreated()->json('data.id');
        $this->postJson('/api/productos-pedido', $payload + ['pedido_id' => $order->id], $adminHeaders())->assertConflict();
        $this->patchJson('/api/productos-pedido/'.$line->id, ['cantidad' => 2], $adminHeaders())->assertConflict();
        $this->patchJson('/api/productos-pedido/'.$legacyLine, ['pedido_id' => $order->id], $adminHeaders())->assertConflict();
        $this->deleteJson('/api/productos-pedido/'.$line->id, [], $adminHeaders())->assertConflict();
        $this->deleteJson('/api/productos-pedido/'.$legacyLine, [], $adminHeaders())->assertOk();

        $driver = Repartidor::create(['nombres' => 'Luis', 'apellidos' => 'Luna', 'telefono' => '5551234567', 'licencia' => 'PRUEBA-1']);
        $address = Direccion::create([
            'cliente_id' => $customer->id, 'calle' => 'Norte', 'numero' => '1',
            'colonia' => 'Centro', 'ciudad' => 'Guadalajara', 'codigo_postal' => '44100',
        ]);
        $delivery = ['pedido_id' => $order->id, 'repartidor_id' => $driver->id, 'direccion_id' => $address->id, 'fecha' => '2026-11-25'];
        $deliveryId = $this->postJson('/api/entregas', $delivery, $adminHeaders())->assertCreated()->json('data.id');
        $this->getJson(self::ORDERS.'/'.$order->id, $this->bearer($customer))->assertOk()
            ->assertJsonPath('data.puede_cancelarse', false)->assertJsonPath('data.motivo_no_cancelable', 'El pedido ya tiene una entrega asignada.');
        $this->postJson(self::ORDERS.'/'.$order->id.'/cancelacion', [], $this->bearer($customer))->assertConflict()
            ->assertJsonPath('code', 'order_not_cancellable');
        $this->patchJson('/api/entregas/'.$deliveryId, ['pedido_id' => $legacy->id], $adminHeaders())->assertOk();
        $this->postJson(self::ORDERS.'/'.$order->id.'/cancelacion', [], $this->bearer($customer))->assertOk();
        $this->postJson('/api/entregas', $delivery, $adminHeaders())->assertConflict();
        $this->patchJson('/api/entregas/'.$deliveryId, ['pedido_id' => $order->id], $adminHeaders())->assertConflict();
        $this->getJson('/api/pedidos/'.$order->id, $adminHeaders())->assertOk();
        $this->assertSame(3, $this->product->refresh()->existencia);
    }

    public function test_protected_line_rejects_image_before_external_upload(): void
    {
        $orderId = $this->requestOrder($this->customer(), $this->payload(1))->assertCreated()->json('data.id');
        $line = Pedido::findOrFail($orderId)->productosPedido()->firstOrFail();
        $before = $line->getRawOriginal();
        $cloudinary = $this->mock(CloudinaryImageService::class);
        $cloudinary->shouldNotReceive('subir');
        $disk = Storage::fake('public');

        $this->withHeaders($this->tokenHeaders($this->adminToken()) + ['Accept' => 'application/json'])
            ->patch('/api/productos-pedido/'.$line->id, [
                'cantidad' => 2,
                'imagen' => UploadedFile::fake()->image('renglon.png'),
            ])->assertConflict();

        $this->assertSame($before, $line->refresh()->getRawOriginal());
        $this->assertSame([], $disk->allFiles());
    }

    private function adminToken(): string
    {
        $this->authenticateWebAdministrator();
        $administrator = Auth::guard('admin')->user();
        $administrator->save();

        return $administrator->createToken('test-admin', ['admin'])->plainTextToken;
    }

    private function customer(): Cliente
    {
        return Cliente::create([
            'nombres' => 'Ana', 'apellidos' => 'López', 'correo' => Str::uuid().'@example.test',
            'contraseña' => Hash::make('Prueba12345'), 'estado' => true,
        ]);
    }

    private function payload(int $quantity): array
    {
        return ['metodo_pago_id' => $this->payment->id, 'productos' => [['producto_id' => $this->product->id, 'cantidad' => $quantity]]];
    }

    private function requestOrder(Cliente $customer, array $payload, ?string $key = null)
    {
        return $this->postJson(self::ORDERS, $payload, $this->bearer($customer) + ['Idempotency-Key' => $key ?? (string) Str::uuid()]);
    }

    private function bearer(Cliente $customer): array
    {
        return $this->tokenHeaders($customer->createToken('test-customer', ['customer'])->plainTextToken);
    }

    private function tokenHeaders(string $token): array
    {
        Auth::forgetGuards();

        return ['Authorization' => 'Bearer '.$token];
    }
}
