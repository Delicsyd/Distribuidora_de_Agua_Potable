<?php

namespace App\Http\Controllers;

use App\Models\Direccion;
use Illuminate\Http\Request;

class DireccionController extends DemoCrudController
{
    protected string $modulo = 'direcciones';
    protected string $ruta = '/direcciones';
    protected string $vista = 'direcciones';
    protected string $modelo = Direccion::class;
    protected array $campos = [
        'cliente_id' => ['etiqueta' => 'Cliente', 'tipo' => 'select', 'obligatorio' => true],
        'calle' => ['etiqueta' => 'Calle', 'tipo' => 'text', 'obligatorio' => true],
        'numero' => ['etiqueta' => 'Número', 'tipo' => 'text', 'obligatorio' => true],
        'colonia' => ['etiqueta' => 'Colonia', 'tipo' => 'text', 'obligatorio' => true],
        'ciudad' => ['etiqueta' => 'Ciudad', 'tipo' => 'text', 'obligatorio' => true],
        'codigo_postal' => ['etiqueta' => 'Código postal', 'tipo' => 'text', 'obligatorio' => true],
        'referencia' => ['etiqueta' => 'Referencia', 'tipo' => 'textarea'],
        'imagen' => ['etiqueta' => 'Fotografía de referencia del domicilio', 'tipo' => 'image'],
        'estado' => ['etiqueta' => 'Estado', 'tipo' => 'select'],
    ];

    protected array $reglas = [
        'cliente_id' => 'required|integer|exists:clientes,id',
        'calle' => 'required|string|max:255',
        'numero' => 'required|string|max:255',
        'colonia' => 'required|string|max:255',
        'ciudad' => 'required|string|max:255',
        'codigo_postal' => 'required|string|size:5',
        'referencia' => 'nullable|string|max:255',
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
