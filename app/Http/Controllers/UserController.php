<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class UserController extends DemoCrudController
{
    protected string $modulo = 'usuarios';
    protected string $ruta = '/usuarios';
    protected string $vista = 'usuarios';
    protected string $modelo = User::class;
    protected array $campos = [
        'name' => ['etiqueta' => 'Nombre', 'tipo' => 'text', 'obligatorio' => true],
        'email' => ['etiqueta' => 'Correo electrónico', 'tipo' => 'email', 'obligatorio' => true],
        'password' => ['etiqueta' => 'Contraseña', 'tipo' => 'password', 'obligatorio' => true],
    ];

    protected array $reglas = [
        'name' => 'required|string|max:255',
        'email' => 'required|email|max:255|unique:users,email',
        'password' => 'required|string|min:8|max:255',
    ];

    public function listar() { return $this->listarRegistros(); }
    public function vistaFormulario() { return $this->mostrarFormulario(); }
    public function registrar(Request $request) { return $this->guardarRegistro($request); }
    public function vistaEdicion(Request $request) { return $this->mostrarEdicion($request); }
    public function actualizar(Request $request) { return $this->guardarRegistro($request, true); }
    public function vistaMostrar(Request $request) { return $this->mostrarRegistro($request); }
    public function borrar(Request $request) { return $this->eliminarRegistro($request); }
}
