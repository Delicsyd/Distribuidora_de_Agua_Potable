<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminSessionService;
use App\Services\ApiAdminService;
use Illuminate\Http\Client\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ResourceController extends Controller
{
    private const RESOURCES = [
        'administradores' => [
            'title' => 'Administradores',
            'singular' => 'administrador',
            'columns' => ['nombres', 'apellidos', 'usuario', 'correo', 'estado'],
            'fields' => [
                'nombres' => ['Nombres', 'text', 'required' => true],
                'apellidos' => ['Apellidos', 'text', 'required' => true],
                'correo' => ['Correo electrónico', 'email', 'required' => true],
                'usuario' => ['Usuario', 'text', 'required' => true],
                'password' => ['Contraseña', 'password', 'required' => true],
                'password_confirmation' => ['Confirmar contraseña', 'password', 'required' => true],
                'url_imagen' => ['URL pública de la imagen', 'url', 'required' => true],
                'rol_id' => ['Rol', 'select', 'related' => 'roles', 'required' => true],
                'telefono' => ['Teléfono', 'tel', 'required' => true],
                'direccion' => ['Dirección', 'text'],
                'estado' => ['Estado', 'select', 'options' => ['Activo' => 'Activo', 'Inactivo' => 'Inactivo'], 'required' => true],
            ],
        ],
        'productos' => [
            'title' => 'Productos',
            'singular' => 'producto',
            'columns' => ['nombre', 'precio', 'existencia', 'estado'],
            'fields' => [
                'nombre' => ['Nombre', 'text', 'required' => true],
                'descripcion' => ['Descripción', 'textarea'],
                'categoria_id' => ['Categoría', 'select', 'related' => 'categorias', 'required' => true],
                'presentacion_id' => ['Presentación', 'select', 'related' => 'presentaciones', 'required' => true],
                'marca_id' => ['Marca', 'select', 'related' => 'marcas', 'required' => true],
                'precio' => ['Precio', 'number', 'step' => '0.01', 'required' => true],
                'existencia' => ['Existencia', 'number', 'step' => '1', 'default' => 0],
                'descuento' => ['Descuento', 'number', 'step' => '0.01', 'default' => 0],
                'imagen' => ['Imagen principal', 'image'],
                'imagen_secundaria' => ['Imagen secundaria', 'image'],
                'imagen_terciaria' => ['Imagen terciaria', 'image'],
                'estado' => ['Estado', 'select', 'options' => [1 => 'Activo', 0 => 'Inactivo'], 'default' => 1],
            ],
        ],
        'proveedores' => [
            'title' => 'Proveedores',
            'singular' => 'proveedor',
            'columns' => ['nombre', 'contacto', 'correo', 'telefono', 'estado'],
            'fields' => [
                'nombre' => ['Nombre', 'text', 'required' => true],
                'contacto' => ['Contacto', 'text'],
                'correo' => ['Correo electrónico', 'email'],
                'telefono' => ['Teléfono', 'tel'],
                'direccion' => ['Dirección', 'text'],
                'imagen' => ['Imagen', 'image'],
                'estado' => ['Estado', 'select', 'options' => [1 => 'Activo', 0 => 'Inactivo'], 'default' => 1],
            ],
        ],
        'clientes' => [
            'title' => 'Clientes',
            'singular' => 'cliente',
            'columns' => ['nombres', 'apellidos', 'correo', 'telefono', 'estado'],
            'fields' => [
                'nombres' => ['Nombres', 'text', 'required' => true],
                'apellidos' => ['Apellidos', 'text', 'required' => true],
                'correo' => ['Correo electrónico', 'email', 'required' => true],
                'password' => ['Contraseña', 'password', 'required' => true],
                'telefono' => ['Teléfono', 'tel'],
                'imagen' => ['Imagen', 'image'],
                'estado' => ['Estado', 'select', 'options' => [1 => 'Activo', 0 => 'Inactivo'], 'default' => 1],
            ],
        ],
        'pedidos' => [
            'title' => 'Pedidos',
            'singular' => 'pedido',
            'columns' => ['cliente_id', 'fecha', 'total', 'estado'],
            'fields' => [
                'cliente_id' => ['Cliente (ID)', 'number'],
                'metodo_pago_id' => ['Método de pago (ID)', 'number'],
                'fecha' => ['Fecha', 'text'],
                'iva' => ['IVA', 'number'],
                'descuento' => ['Descuento', 'number'],
                'total' => ['Total', 'number'],
                'imagen' => ['Imagen', 'image'],
                'estado' => ['Estado', 'select', 'options' => [1 => 'Activo', 0 => 'Inactivo']],
            ],
        ],
    ];

    public function __construct(private ApiAdminService $api, private AdminSessionService $adminSession)
    {
    }

    public function index(Request $request, string $resource)
    {
        $response = $this->api->resource('GET', $resource);

        if ($this->accessDenied($response)) {
            return $this->adminSession->expired($request);
        }

        $records = $response->json('data');
        $loaded = $response->successful() && is_array($records) && array_is_list($records);

        return response()->view('admin.recursos.index', [
            'resource' => $resource,
            'definition' => self::RESOURCES[$resource],
            'records' => $loaded ? $records : [],
            'loadError' => ! $loaded,
        ], $loaded ? 200 : 503);
    }

    public function create(Request $request, string $resource)
    {
        return $this->form($request, $resource);
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        return $this->save($request, $resource);
    }

    public function show(Request $request, int $id, string $resource)
    {
        $record = $this->loadRecord($request, $resource, $id);

        if ($record instanceof RedirectResponse) {
            return $record;
        }

        return view('admin.recursos.show', [
            'resource' => $resource,
            'definition' => self::RESOURCES[$resource],
            'record' => $record,
        ]);
    }

    public function edit(Request $request, int $id, string $resource)
    {
        $record = $this->loadRecord($request, $resource, $id);

        return $record instanceof RedirectResponse ? $record : $this->form($request, $resource, $record);
    }

    public function update(Request $request, int $id, string $resource): RedirectResponse
    {
        return $this->save($request, $resource, $id);
    }

    public function destroy(Request $request, int $id, string $resource): RedirectResponse
    {
        $response = $this->api->resource('DELETE', $resource, $id);

        if ($this->accessDenied($response)) {
            return $this->adminSession->expired($request);
        }

        if (! $response->successful()) {
            return $this->listing($resource)->with('error', $this->failureMessage($response, 'No fue posible eliminar el registro.'));
        }

        return $this->listing($resource)->with('success', 'Registro eliminado.');
    }

    private function form(Request $request, string $resource, array $record = [])
    {
        $definition = self::RESOURCES[$resource];
        $related = [];

        foreach ($definition['fields'] as $field => $config) {
            if (! isset($config['related'])) {
                continue;
            }

            $response = $this->api->resource('GET', $config['related']);

            if ($this->accessDenied($response)) {
                return $this->adminSession->expired($request);
            }

            $options = $response->json('data');

            if (! $response->successful() || ! is_array($options) || ! array_is_list($options)) {
                return $this->listing($resource)->with('error', 'No fue posible cargar las opciones del formulario.');
            }

            $related[$field] = array_column($options, 'nombre', 'id');
        }

        return view('admin.recursos.form', compact('resource', 'definition', 'related', 'record'));
    }

    private function loadRecord(Request $request, string $resource, int $id): array|RedirectResponse
    {
        $response = $this->api->resource('GET', $resource, $id);

        if ($this->accessDenied($response)) {
            return $this->adminSession->expired($request);
        }

        $record = $response->json('data');

        if (! $response->successful() || ! is_array($record) || ! isset($record['id'])) {
            return $this->listing($resource)->with('error', $this->failureMessage($response, 'No fue posible consultar el registro.'));
        }

        return $record;
    }

    private function save(Request $request, string $resource, ?int $id = null): RedirectResponse
    {
        $fields = self::RESOURCES[$resource]['fields'];
        $data = $request->only(array_keys($fields));

        foreach ($fields as $field => $config) {
            if ($config[1] !== 'image' && $config[1] !== 'url') {
                continue;
            }

            if ($config[1] === 'image' && $request->file("archivo_{$field}") !== null) {
                $request->validate(["archivo_{$field}" => ['file', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120']]);
                $data[$field] = $request->file("archivo_{$field}");
                continue;
            }

            if ($config[1] === 'image' && ! $request->filled($field)) {
                unset($data[$field]);
                continue;
            }

            $request->validate([$field => ['sometimes', 'nullable', 'url:http,https', 'max:255']]);
        }

        if ($request->filled('password')) {
            $data['contraseña'] = $data['password'];

            if (isset($fields['password_confirmation'])) {
                $data['contraseña_confirmation'] = $data['password_confirmation'] ?? null;
            }
        }

        unset($data['password'], $data['password_confirmation']);

        $response = $this->api->resource($request->method(), $resource, $id, $data);
        $oldInput = $request->only(array_diff(array_keys($fields), ['password', 'password_confirmation']));

        if ($this->accessDenied($response)) {
            return $this->adminSession->expired($request);
        }

        if ($response->unprocessableEntity()) {
            $errors = $response->json('errors', []);
            $errors = is_array($errors) ? $errors : [];

            if (isset($errors['contraseña'])) {
                $errors['password'] = $errors['contraseña'];
                unset($errors['contraseña']);
            }

            return back()->withErrors($errors ?: ['formulario' => $this->failureMessage($response, 'Revisa los datos enviados.')])
                ->withInput($oldInput);
        }

        if (! $response->successful()) {
            $message = $response->status() === 503 && $response->json('code') === 'image_storage_unavailable'
                ? 'No se guardaron los cambios porque el servicio de imágenes no respondió. Selecciona los archivos de nuevo e inténtalo otra vez.'
                : $this->failureMessage($response, 'No fue posible guardar el registro.');

            return back()->with('error', $message)
                ->withInput($oldInput);
        }

        return $this->listing($resource)->with('success', $id === null ? 'Registro creado.' : 'Registro actualizado.');
    }

    private function accessDenied(Response $response): bool
    {
        return in_array($response->status(), [401, 403], true);
    }

    private function listing(string $resource): RedirectResponse
    {
        return redirect()->route("admin.{$resource}.index");
    }

    private function failureMessage(Response $response, string $fallback): string
    {
        $message = $response->json('message');

        return $response->clientError() && is_string($message) ? $message : $fallback;
    }
}
