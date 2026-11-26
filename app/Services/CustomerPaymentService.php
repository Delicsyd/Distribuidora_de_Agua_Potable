<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\Pago;
use App\Models\Pedido;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class CustomerPaymentService
{
    public function __construct(private readonly PayPalService $paypal) {}

    public function start(Cliente $customer, string $id): array
    {
        $payment = DB::transaction(function () use ($customer, $id) {
            $order = $this->lockedOrder($customer, $id);
            $payment = $order->pago()->first();
            abort_if($payment !== null && ! in_array($payment->estado, [Pago::PENDIENTE, Pago::CAPTURANDO, Pago::ERROR], true),
                409, 'Este pago ya se cerró. Consulta su estado.');
            if ($payment === null) {
                $this->paypal->requireConfiguration();
            }

            return $payment ?? $order->pago()->create([
                'proveedor' => 'paypal', 'estado' => Pago::PENDIENTE, 'importe' => $order->total, 'moneda' => 'MXN',
                'clave_creacion' => (string) Str::uuid(), 'clave_captura' => (string) Str::uuid(),
            ]);
        });

        if ($payment->orden_paypal !== null) {
            return $this->startResult($payment);
        }

        try {
            return $this->createRemoteOrder($customer, $id);
        } catch (HttpExceptionInterface $e) {
            if (in_array($e->getStatusCode(), [502, 503], true)) {
                DB::transaction(function () use ($customer, $id) {
                    $order = $customer->pedidos()->lockForUpdate()->findOrFail($id);
                    $order->pago()->whereNull('orden_paypal')->where('estado', Pago::PENDIENTE)
                        ->update(['estado' => Pago::ERROR]);
                });
            }

            throw $e;
        }
    }

    private function createRemoteOrder(Cliente $customer, string $id): array
    {
        return $this->remote(function () use ($customer, $id) {
            $token = $this->paypal->token();

            return DB::transaction(function () use ($customer, $id, $token) {
                $order = $this->lockedOrder($customer, $id);
                $payment = $order->pago()->firstOrFail();
                abort_unless(in_array($payment->estado, [Pago::PENDIENTE, Pago::ERROR], true),
                    409, 'Consulta el estado del pago.');
                if ($payment->orden_paypal !== null) {
                    return $this->startResult($payment);
                }
                abort_if($payment->created_at->lt(now()->subHours(5)), 409, 'No se puede recuperar automáticamente la orden inicial de PayPal.');
                $callback = rtrim((string) config('services.paypal.return_base_url'), '/').'/cliente/pedidos/'.$id.'/pago';
                $remote = $this->paypal->create($token, [
                    'intent' => 'CAPTURE',
                    'purchase_units' => [[
                        'reference_id' => (string) $order->id,
                        'amount' => ['currency_code' => $payment->moneda, 'value' => $payment->importe],
                    ]],
                    'payment_source' => ['paypal' => ['experience_context' => [
                        'shipping_preference' => 'NO_SHIPPING',
                        'user_action' => 'PAY_NOW',
                        'return_url' => $callback.'/retorno',
                        'cancel_url' => $callback.'/salida',
                    ]]],
                ], $payment->clave_creacion);

                $approval = collect($remote['links'] ?? [])->first(fn ($link) => is_array($link)
                    && in_array($link['rel'] ?? null, ['payer-action', 'approve'], true)
                    && PayPalService::approvalUrl($link['href'] ?? null));
                abort_unless($this->identifier($remote['id'] ?? null), 502, 'PayPal no devolvió una orden válida.');
                $payment->orden_paypal = $remote['id'];
                $payment->url_aprobacion = $approval['href'] ?? null;
                $payment->estado = Pago::PENDIENTE;
                $payment->save();

                return $this->startResult($payment);
            });
        });
    }

    public function capture(Cliente $customer, string $id): Pago
    {
        $payment = DB::transaction(function () use ($customer, $id) {
            $order = $this->lockedOrder($customer, $id);
            $payment = $order->pago()->firstOrFail();
            if ($payment->estado === Pago::COMPLETADO) {
                return $payment;
            }
            abort_unless(in_array($payment->estado, [Pago::PENDIENTE, Pago::CAPTURANDO], true)
                && $payment->orden_paypal !== null, 409, 'No hay una orden de PayPal disponible para capturar.');
            $this->paypal->requireConfiguration();
            if ($payment->estado !== Pago::CAPTURANDO) {
                $payment->estado = Pago::CAPTURANDO;
                $payment->save();
            }

            return $payment;
        });
        if ($payment->estado === Pago::COMPLETADO) {
            return $payment;
        }

        return $this->remote(function () use ($customer, $id) {
            $token = $this->paypal->token();

            return DB::transaction(function () use ($customer, $id, $token) {
                $order = $this->lockedOrder($customer, $id);
                $payment = $order->pago()->firstOrFail();
                if ($payment->estado === Pago::COMPLETADO) {
                    return $payment;
                }
                abort_unless($payment->estado === Pago::CAPTURANDO, 409, 'El pago ya no está disponible para captura.');

                $remote = $this->paypal->order($token, $payment->orden_paypal);
                $unit = $this->verifiedUnit($payment, $remote);
                if ($this->recordCapture($payment, $unit, $remote['status'] ?? null)) {
                    return $payment;
                }

                if (($remote['status'] ?? null) !== 'APPROVED') {
                    if (in_array($remote['status'] ?? null, ['CREATED', 'PAYER_ACTION_REQUIRED', 'VOIDED'], true)) {
                        $payment->estado = $remote['status'] === 'VOIDED' ? Pago::CANCELADO : Pago::PENDIENTE;
                        $payment->save();
                    }

                    return $payment;
                }

                abort_if($payment->updated_at->lt(now()->subHours(5)), 409,
                    'La ventana de recuperación venció. Revisa la orden en PayPal antes de continuar.');
                $remote = $this->paypal->capture($token, $payment->orden_paypal, $payment->clave_captura);
                $this->recordCapture($payment, $this->verifiedUnit($payment, $remote, false), $remote['status'] ?? null);

                return $payment;
            });
        });
    }

    private function lockedOrder(Cliente $customer, string $id): Pedido
    {
        $order = $customer->pedidos()->lockForUpdate()->findOrFail($id);
        abort_unless($order->estado_pedido === Pedido::CONFIRMADO
            && $order->total > 0 && $order->inventario_devuelto_at === null,
            409, 'Este pedido no está disponible para pago.');

        return $order;
    }

    private function startResult(Pago $payment): array
    {
        return [
            'pago' => $payment,
            'url_aprobacion' => $payment->estado === Pago::PENDIENTE && PayPalService::approvalUrl($payment->url_aprobacion)
                ? $payment->url_aprobacion : null,
        ];
    }

    private function verifiedUnit(Pago $payment, array $remote, bool $verifyOrderAmount = true): array
    {
        $units = $remote['purchase_units'] ?? [];
        $unit = $units[0] ?? [];
        abort_unless(($remote['id'] ?? null) === $payment->orden_paypal && is_array($units) && count($units) === 1
            && is_array($unit) && ($unit['reference_id'] ?? null) === (string) $payment->pedido_id
            && (! $verifyOrderAmount || $this->matchesAmount($unit['amount'] ?? [], $payment)),
            502, 'No fue posible verificar el importe y la referencia en PayPal.');

        return $unit;
    }

    private function recordCapture(Pago $payment, array $unit, mixed $orderStatus): bool
    {
        $captures = $unit['payments']['captures'] ?? [];
        if ($captures === []) {
            abort_if($orderStatus === 'COMPLETED', 502, 'La orden de PayPal no incluye una captura verificable.');

            return false;
        }

        $capture = $captures[0] ?? [];
        abort_unless(is_array($captures) && count($captures) === 1 && is_array($capture)
            && $this->matchesAmount($capture['amount'] ?? [], $payment) && $this->identifier($capture['id'] ?? null),
            502, 'No fue posible verificar la captura en PayPal.');

        if (($capture['status'] ?? null) === 'COMPLETED' && $orderStatus === 'COMPLETED') {
            $payment->estado = Pago::COMPLETADO;
            $payment->transaccion = $capture['id'];
            $payment->capturado_at = isset($capture['create_time']) ? CarbonImmutable::parse($capture['create_time']) : now();
            $payment->save();
        } elseif (in_array($capture['status'] ?? null, ['DECLINED', 'FAILED'], true)) {
            $payment->estado = Pago::RECHAZADO;
            $payment->save();
        }

        return true;
    }

    private function matchesAmount(mixed $remote, Pago $payment): bool
    {
        $value = is_array($remote) ? ($remote['value'] ?? null) : null;
        if (! is_string($value) || ($remote['currency_code'] ?? null) !== $payment->moneda
            || ! preg_match('/^(\d{1,8})(?:\.(\d{1,2}))?$/D', $value, $parts)) {
            return false;
        }

        return ((int) $parts[1]).'.'.str_pad($parts[2] ?? '', 2, '0') === $payment->importe;
    }

    private function identifier(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[A-Z0-9]{1,64}$/D', $value) === 1;
    }

    private function remote(callable $action): mixed
    {
        try {
            return $action();
        } catch (ConnectionException) {
            abort(502, 'No hubo respuesta de PayPal Sandbox. Consulta el estado antes de reintentar.');
        }
    }
}
