<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CustomerPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerPaymentController extends Controller
{
    public function start(Request $request, string $id, CustomerPaymentService $payments): JsonResponse
    {
        return response()->json(['data' => $payments->start($request->user(), $id)]);
    }

    public function capture(Request $request, string $id, CustomerPaymentService $payments): JsonResponse
    {
        return response()->json(['data' => $payments->capture($request->user(), $id)]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $order = $request->user()->pedidos()->findOrFail($id);

        return response()->json(['data' => $order->pago()->first()]);
    }
}
