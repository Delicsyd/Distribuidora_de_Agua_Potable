<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MetodoPago;
use App\Services\CustomerOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CustomerOrderController extends Controller
{
    private const DETAILS = ['metodoPago:id,nombre', 'productosPedido.producto:id,nombre', 'pago'];

    public function store(Request $request, CustomerOrderService $service): JsonResponse
    {
        $key = Validator::make(['clave' => $request->header('Idempotency-Key')], [
            'clave' => ['required', 'uuid'],
        ])->validate()['clave'];

        $data = $request->validate([
            'metodo_pago_id' => ['required', 'integer', 'min:1'],
            'productos' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'productos.*' => ['required', 'array:producto_id,cantidad'],
            'productos.*.producto_id' => ['required', 'integer', 'min:1', 'distinct'],
            'productos.*.cantidad' => ['required', 'integer', 'min:1', 'max:2147483647'],
        ]);

        [$order, $created] = $service->create($request->user(), strtolower($key), $data);

        return response()->json(['data' => $order->refresh()->load(self::DETAILS)], $created ? 201 : 200);
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json($request->user()->pedidos()->with(['metodoPago:id,nombre', 'pago'])
            ->when($request->boolean('con_pago'), fn ($query) => $query->whereHas('pago'))
            ->orderByDesc('id')->paginate(20));
    }

    public function show(Request $request, string $id, CustomerOrderService $service): JsonResponse
    {
        $order = $request->user()->pedidos()->with(self::DETAILS)->withExists('entregas')->findOrFail($id);
        $reason = $service->cancellationReason($order, $order->entregas_exists, $order->pago);
        $order->makeHidden('entregas_exists');

        return response()->json(['data' => $order->toArray() + [
            'puede_cancelarse' => $reason === null,
            'motivo_no_cancelable' => $reason,
        ]]);
    }

    public function cancel(Request $request, string $id, CustomerOrderService $service): JsonResponse
    {
        $order = $service->cancel($request->user(), $id);

        return response()->json(['data' => $order->load(self::DETAILS)]);
    }

    public function paymentMethods(): JsonResponse
    {
        return response()->json(['data' => MetodoPago::query()->where('estado', true)
            ->orderBy('nombre')->get(['id', 'nombre', 'descripcion'])]);
    }
}
