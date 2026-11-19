<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use Illuminate\Http\Request;

class PedidoController extends DemoCrudController
{
    protected string $modulo = 'pedidos';
    protected string $ruta = '/pedidos';
    protected string $vista = 'pedidos';
    protected string $modelo = Pedido::class;
    protected array $campos = [
        'cliente_id' => ['etiqueta' => 'Cliente', 'tipo' => 'select', 'obligatorio' => true],
        'metodo_pago_id' => ['etiqueta' => 'Método de pago', 'tipo' => 'select', 'obligatorio' => true],
        'fecha' => ['etiqueta' => 'Fecha', 'tipo' => 'date', 'obligatorio' => true],
        'iva' => ['etiqueta' => 'IVA', 'tipo' => 'number'],
        'descuento' => ['etiqueta' => 'Descuento', 'tipo' => 'number'],
        'total' => ['etiqueta' => 'Total', 'tipo' => 'number', 'obligatorio' => true],
        'imagen' => ['etiqueta' => 'Comprobante del pedido', 'tipo' => 'image'],
        'estado' => ['etiqueta' => 'Estado', 'tipo' => 'select'],
    ];

    public function listar() { return $this->listarRegistros(); }
    public function vistaMostrar(Request $request) { return $this->mostrarRegistro($request); }
    public function borrar(Request $request) { return $this->eliminarRegistro($request); }
}
