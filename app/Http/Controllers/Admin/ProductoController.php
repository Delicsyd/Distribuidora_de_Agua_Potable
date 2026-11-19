<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminSessionService;
use App\Services\ApiAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\Request;

class ProductoController extends Controller
{
    protected $api;
    protected AdminSessionService $adminSession;

    public function __construct(ApiAdminService $api, AdminSessionService $adminSession)
    {
        $this->api = $api;
        $this->adminSession = $adminSession;
    }

    public function index()
    {
        if (!session()->has('api_admin_token')) {
            return redirect()->route('admin.login');
        }

        $respuesta = $this->api->get('productos');

        if ($this->isUnauthorized($respuesta)) {
            return $this->logoutAndRedirect();
        }

        if ($respuesta->failed()) {
            return back()->with(
                'error',
                'No fue posible consultar los productos desde la API.'
            );
        }

        $productos = $respuesta->json('data', []);

        return view('admin.productos.index', compact('productos'));
    }

    public function show($id)
{
    if (!session()->has('api_admin_token')) {
        return redirect()->route('admin.login');
    }

    $respuesta = $this->api->get('productos', $id);

    if ($this->isUnauthorized($respuesta)) {
        return $this->logoutAndRedirect();
    }

    if ($respuesta->failed()) {
        return redirect()
            ->route('admin.productos.index')
            ->with('error', 'No fue posible consultar el producto.');
    }

    $producto = $respuesta->json('data');

    return view('admin.productos.show', compact('producto'));
}

    public function create()
    {
        if (!session()->has('api_admin_token')) {
            return redirect()->route('admin.login');
        }

        $options = $this->productOptions();
        if ($options instanceof RedirectResponse) {
            return $options;
        }

        return view('admin.productos.create', $options);
    }
public function edit($id)
{
    if (!session()->has('api_admin_token')) {
        return redirect()->route('admin.login');
    }

    $respuesta = $this->api->get('productos', $id);

    if ($this->isUnauthorized($respuesta)) {
        return $this->logoutAndRedirect();
    }

    if ($respuesta->failed()) {
        return redirect()
            ->route('admin.productos.index')
            ->with('error', 'No fue posible consultar el producto.');
    }

    $producto = $respuesta->json('data');

    $options = $this->productOptions();
    if ($options instanceof RedirectResponse) {
        return $options;
    }

    return view('admin.productos.edit', array_merge($options, compact('producto')));
}
    public function store(Request $request)
    {
        if (!session()->has('api_admin_token')) {
            return redirect()->route('admin.login');
        }

        $datos = $request->except('_token');

        $respuesta = $this->hasImageUploads($datos)
            ? $this->api->postConImagenes('productos', $datos)
            : $this->api->post('productos', $datos);

        if ($this->isUnauthorized($respuesta)) {
            return $this->logoutAndRedirect();
        }

        if ($respuesta->status() === 422) {
            return back()
                ->withErrors($respuesta->json('errors') ?? [])
                ->withInput();
        }

        if ($respuesta->failed()) {
            return back()
                ->with('error', 'No fue posible registrar el producto.')
                ->withInput();
        }

        return redirect()
            ->route('admin.productos.index')
            ->with('success', 'Producto registrado correctamente.');
    }
    public function update(Request $request, $id)
{
    if (!session()->has('api_admin_token')) {
        return redirect()->route('admin.login');
    }

    $datos = $request->except(['_token', '_method']);
    $respuesta = $this->hasImageUploads($datos)
        ? $this->api->putConImagenes('productos', $id, $datos)
        : $this->api->put('productos', $id, $datos);

    if ($this->isUnauthorized($respuesta)) {
        return $this->logoutAndRedirect();
    }

    if ($respuesta->status() === 422) {
        return back()
            ->withErrors($respuesta->json('errors') ?? [])
            ->withInput();
    }

    if ($respuesta->failed()) {
        return back()
            ->with('error', 'No fue posible actualizar el producto.')
            ->withInput();
    }

    return redirect()
        ->route('admin.productos.index')
        ->with('success', 'Producto actualizado correctamente.');
}
public function destroy($id)
{
    if (!session()->has('api_admin_token')) {
        return redirect()->route('admin.login');
    }

    $respuesta = $this->api->delete('productos', $id);

    if ($this->isUnauthorized($respuesta)) {
        return $this->logoutAndRedirect();
    }

    if ($respuesta->failed()) {
        return redirect()
            ->route('admin.productos.index')
            ->with('error', 'No fue posible eliminar el producto.');
    }

    return redirect()
        ->route('admin.productos.index')
        ->with('success', 'Producto eliminado correctamente.');
}

    private function hasImageUploads(array $datos): bool
    {
        return collect($datos)->contains(
            fn ($value) => $value instanceof UploadedFile
        );
    }

    private function productOptions(): array|RedirectResponse
    {
        $options = [];

        foreach ([
            'categorias' => 'categorias',
            'presentaciones' => 'presentaciones',
            'marcas' => 'marcas',
        ] as $key => $resource) {
            $response = $this->api->get($resource);

            if ($this->isUnauthorized($response)) {
                return $this->logoutAndRedirect();
            }

            $records = $response->json('data');
            if (! $response->successful() || ! is_array($records)) {
                return redirect()->route('admin.productos.index')
                    ->with('error', 'No fue posible cargar el catálogo de productos relacionado.');
            }

            $options[$key] = $records;
        }

        return $options;
    }

    private function isUnauthorized($response): bool
    {
        return in_array($response->status(), [401, 403], true) || $response->unauthorized();
    }

    private function logoutAndRedirect(): RedirectResponse
    {
        $this->adminSession->logout(request());

        return redirect()->route('admin.login');
    }
}
