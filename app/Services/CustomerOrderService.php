<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\MetodoPago;
use App\Models\Pedido;
use App\Models\Pago;
use App\Models\Producto;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\ValidationException;

class CustomerOrderService
{
    public function create(Cliente $customer, string $key, array $data): array
    {
        $items = collect($data['productos'])->mapWithKeys(fn ($item) => [
            (int) $item['producto_id'] => (int) $item['cantidad'],
        ])->sortKeys();
        $paymentId = (int) $data['metodo_pago_id'];
        $fingerprint = hash('sha256', json_encode([$paymentId, $items->all()], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($customer, $key, $items, $paymentId, $fingerprint) {
            $customer = Cliente::query()->lockForUpdate()->findOrFail($customer->getKey());
            abort_unless($customer->estado, 403);
            $existing = $customer->pedidos()->where('clave_idempotencia', $key)->first();
            if ($existing !== null) {
                if ($existing->huella_solicitud !== $fingerprint) {
                    $this->conflict('idempotency_conflict', 'Esta clave ya se usó con otro pedido.');
                }

                return [$existing, false];
            }

            $payment = MetodoPago::query()->where('estado', true)->sharedLock()->find($paymentId);
            if ($payment === null) {
                throw ValidationException::withMessages(['metodo_pago_id' => 'Selecciona un método de pago activo.']);
            }

            $products = Producto::query()->whereKey($items->keys()->all())
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $lines = [];
            $total = $discountTotal = 0;
            foreach ($items as $id => $quantity) {
                $product = $products->get($id);
                if ($product === null || ! $product->estado || $product->existencia < $quantity) {
                    $this->conflict('insufficient_stock', "No hay existencias suficientes para el producto $id.");
                }

                $price = $this->hundredths($product->precio);
                $rate = $this->hundredths($product->descuento);
                if ($price < 0 || $rate < 0 || $rate > 10000) {
                    $this->conflict('invalid_product_price', "El producto $id tiene un precio o descuento inválido.");
                }
                $discount = intdiv($price * $rate + 5000, 10000);
                $net = $price - $discount;
                $limit = 9999999999;
                abort_if(($net > 0 && $quantity > intdiv($limit - $total, $net))
                    || ($discount > 0 && $quantity > intdiv($limit - $discountTotal, $discount)),
                    422, 'El importe del pedido supera el máximo permitido.');
                $total += $net * $quantity;
                $discountTotal += $discount * $quantity;
                $lines[] = [
                    'producto_id' => $id,
                    'cantidad' => $quantity,
                    'precio' => $product->precio,
                    'descuento' => $product->descuento,
                ];
            }

            $order = $customer->pedidos()->make([
                'metodo_pago_id' => $paymentId,
                'fecha' => today()->toDateString(),
                'iva' => '0.00',
                'total' => $this->decimal($total),
                'descuento' => $this->decimal($discountTotal),
                'estado' => true,
            ]);
            $order->estado_pedido = Pedido::CONFIRMADO;
            $order->inventario_descontado_at = now();
            $order->clave_idempotencia = $key;
            $order->huella_solicitud = $fingerprint;
            $order->save();
            $order->productosPedido()->createMany($lines);
            foreach ($items as $id => $quantity) {
                $products->get($id)->decrement('existencia', $quantity);
            }

            return [$order, true];
        }, 3);
    }

    public function cancel(Cliente $customer, string $id): Pedido
    {
        return DB::transaction(function () use ($customer, $id) {
            $order = $customer->pedidos()->lockForUpdate()->findOrFail($id);
            if ($order->estado_pedido === Pedido::CANCELADO && $order->inventario_devuelto_at !== null) {
                return $order;
            }

            $reason = $this->cancellationReason($order, $order->entregas()->exists(), $order->pago()->first());
            if ($reason !== null) {
                $this->conflict('order_not_cancellable', $reason);
            }

            $lines = $order->productosPedido()->orderBy('producto_id')->get();
            $products = Producto::query()->whereKey($lines->pluck('producto_id')->all())
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($lines as $line) {
                $product = $products->get($line->producto_id);
                abort_if($product->existencia > 2147483647 - $line->cantidad, 409, 'La devolución supera el máximo de existencias.');
                $product->increment('existencia', $line->cantidad);
            }

            $order->estado_pedido = Pedido::CANCELADO;
            $order->inventario_devuelto_at = $order->cancelado_at = now();
            $order->save();
            $order->pago()->whereIn('estado', [Pago::PENDIENTE, Pago::ERROR])->update(['estado' => Pago::CANCELADO]);

            return $order;
        }, 3);
    }

    public function cancellationReason(Pedido $order, bool $hasDelivery, ?Pago $payment): ?string
    {
        return match (true) {
            $order->estado_pedido === Pedido::CANCELADO => 'El pedido ya está cancelado.',
            $payment?->estado === Pago::COMPLETADO => 'El pedido ya está pagado.',
            $payment?->estado === Pago::CAPTURANDO => 'Primero verifica el resultado del pago en PayPal.',
            $hasDelivery => 'El pedido ya tiene una entrega asignada.',
            $order->estado_pedido !== Pedido::CONFIRMADO || $order->inventario_descontado_at === null
                || $order->inventario_devuelto_at !== null => 'Este pedido no se puede cancelar.',
            default => null,
        };
    }

    private function conflict(string $code, string $message): never
    {
        throw new HttpResponseException(response()->json(compact('code', 'message'), 409));
    }

    private function hundredths(string $value): int
    {
        return (int) str_replace('.', '', $value);
    }

    private function decimal(int $value): string
    {
        return sprintf('%d.%02d', intdiv($value, 100), $value % 100);
    }
}
