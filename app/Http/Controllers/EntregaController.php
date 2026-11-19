<?php

namespace App\Http\Controllers;

use App\Models\Entrega;
use Illuminate\Http\Request;

class EntregaController extends DemoCrudController
{
    protected string $modulo = 'entregas';
    protected string $ruta = '/entregas';
    protected string $vista = 'entregas';
    protected string $modelo = Entrega::class;
    protected array $campos = [
        'pedido_id' => ['etiqueta' => 'Pedido', 'tipo' => 'select', 'obligatorio' => true],
        'repartidor_id' => ['etiqueta' => 'Repartidor', 'tipo' => 'select', 'obligatorio' => true],
        'direccion_id' => ['etiqueta' => 'Dirección', 'tipo' => 'select', 'obligatorio' => true],
        'fecha' => ['etiqueta' => 'Fecha', 'tipo' => 'date', 'obligatorio' => true],
        'hora' => ['etiqueta' => 'Hora', 'tipo' => 'time'],
        'imagen' => ['etiqueta' => 'Fotografía de entrega', 'tipo' => 'image'],
        'estado' => ['etiqueta' => 'Estado', 'tipo' => 'select'],
    ];

    protected array $reglas = [
        'pedido_id' => 'required|integer|exists:pedidos,id',
        'repartidor_id' => 'required|integer|exists:repartidores,id',
        'direccion_id' => 'required|integer|exists:direcciones,id',
        'fecha' => 'required|date',
        'hora' => 'nullable|date_format:H:i:s',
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
