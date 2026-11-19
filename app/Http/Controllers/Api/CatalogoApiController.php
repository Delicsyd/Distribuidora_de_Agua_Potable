<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use Illuminate\Http\JsonResponse;

class CatalogoApiController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Producto::query()
                ->where('estado', true)
                ->orderBy('nombre')
                ->get(),
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $producto = Producto::query()
            ->where('estado', true)
            ->find($id);

        if ($producto === null) {
            return response()->json(['message' => 'Producto no encontrado.'], 404);
        }

        return response()->json(['data' => $producto]);
    }
}
