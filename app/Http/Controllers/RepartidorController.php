<?php

namespace App\Http\Controllers;

use App\Models\Repartidor;
use Illuminate\Http\Request;

class RepartidorController extends DemoCrudController
{
    protected string $modulo = 'repartidores';
    protected string $ruta = '/repartidores';
    protected string $vista = 'repartidores';
    protected string $modelo = Repartidor::class;
    protected array $campos = [
        'nombres' => ['etiqueta' => 'Nombres', 'tipo' => 'text', 'obligatorio' => true],
        'apellidos' => ['etiqueta' => 'Apellidos', 'tipo' => 'text', 'obligatorio' => true],
        'telefono' => ['etiqueta' => 'Teléfono', 'tipo' => 'tel', 'obligatorio' => true],
        'licencia' => ['etiqueta' => 'Licencia', 'tipo' => 'text', 'obligatorio' => true],
        'imagen' => ['etiqueta' => 'Fotografía del repartidor', 'tipo' => 'image'],
        'estado' => ['etiqueta' => 'Estado', 'tipo' => 'select'],
    ];

    protected array $reglas = [
        'nombres' => 'required|string|max:255',
        'apellidos' => 'required|string|max:255',
        'telefono' => 'required|string|regex:/^[0-9]{10}$/',
        'licencia' => 'required|string|max:255|unique:repartidores,licencia',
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
