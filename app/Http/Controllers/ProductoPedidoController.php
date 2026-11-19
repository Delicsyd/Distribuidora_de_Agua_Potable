<?php

namespace App\Http\Controllers;

use App\Models\ProductoPedido;
use Illuminate\Http\Request;

class ProductoPedidoController extends DemoCrudController
{
    protected string $modulo = 'productos de pedidos';
    protected string $ruta = '/productos-pedido';
    protected string $vista = 'productos_pedido';
    protected string $modelo = ProductoPedido::class;
    protected array $campos = [
        'pedido_id' => ['etiqueta' => 'Pedido', 'tipo' => 'select', 'obligatorio' => true],
        'producto_id' => ['etiqueta' => 'Producto', 'tipo' => 'select', 'obligatorio' => true],
        'cantidad' => ['etiqueta' => 'Cantidad', 'tipo' => 'number', 'obligatorio' => true],
        'precio' => ['etiqueta' => 'Precio', 'tipo' => 'number', 'obligatorio' => true],
        'descuento' => ['etiqueta' => 'Descuento', 'tipo' => 'number'],
        'imagen' => ['etiqueta' => 'Imagen del producto', 'tipo' => 'image'],
        'estado' => ['etiqueta' => 'Estado', 'tipo' => 'select'],
    ];

    protected array $reglas = [
        'pedido_id' => 'required|integer|exists:pedidos,id',
        'producto_id' => 'required|integer|exists:productos,id',
        'cantidad' => 'required|integer|min:1',
        'precio' => 'required|numeric|min:0',
        'descuento' => 'nullable|numeric|min:0',
        'imagen' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        'estado' => 'required|boolean',
    ];

    public function listar() { return $this->listarRegistros(); }
    public function vistaFormulario() { return $this->mostrarFormulario(); }
    public function registrar(Request $request) { return $this->guardarRegistro($request); }
    public function vistaEdicion(Request $request) { return $this->mostrarEdicion($request); }
    public function actualizar(Request $request) { return $this->guardarRegistro($request, true); }
    public function vistaMostrar(Request $request) { return $this->mostrarRegistro($request); }
    public function borrar(Request $request) { return $this->eliminarRegistro($request); }
}
