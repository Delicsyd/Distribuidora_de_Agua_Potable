<?php

namespace App\Http\Controllers;

use App\Models\MetodoPago;
use Illuminate\Http\Request;

class MetodoPagoController extends DemoCrudController
{
    protected string $modulo = 'métodos de pago';
    protected string $ruta = '/metodos-pago';
    protected string $vista = 'metodos_pago';
    protected string $modelo = MetodoPago::class;
    protected array $campos = [
        'nombre' => ['etiqueta' => 'Nombre', 'tipo' => 'text', 'obligatorio' => true],
        'descripcion' => ['etiqueta' => 'Descripción', 'tipo' => 'textarea'],
        'imagen' => ['etiqueta' => 'Logotipo del método de pago', 'tipo' => 'image'],
        'estado' => ['etiqueta' => 'Estado', 'tipo' => 'select'],
    ];

    protected array $reglas = [
        'nombre' => 'required|string|max:255|unique:metodos_pago,nombre',
        'descripcion' => 'nullable|string',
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
