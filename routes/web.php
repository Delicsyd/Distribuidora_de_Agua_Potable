<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\AdministradorController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\DireccionController;
use App\Http\Controllers\EntregaController;
use App\Http\Controllers\ClimaController;
use App\Http\Controllers\GeolocalizacionController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MarcaController;
use App\Http\Controllers\MetodoPagoController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\PresentacionController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProductoPedidoController;
use App\Http\Controllers\RepartidorController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\TipoCambioController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\ProductoController as AdminProductoController;
use App\Http\Controllers\Admin\ResourceController as AdminResourceController;
use Illuminate\Http\Request;

Route::get('/', function () {
    return view('welcome');
});
Route::controller(AdminAuthController::class)
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/login', 'login')->name('login');

        Route::post('/login', 'autenticar')->name('autenticar');

        Route::post('/logout', 'logout')->name('logout');

        Route::get('/', function () {
            if (!session()->has('api_admin_token')) {
                return redirect()->route('admin.login');
            }

            return view('admin.inicio');
        })->name('inicio');

    });

//CONSULTAR PRODUCTOS MEDIANTE HTTP CLIENT
Route::get('/admin/productos', [AdminProductoController::class, 'index'])
    ->name('admin.productos.index');
    
Route::get('/admin/productos/{id}', [AdminProductoController::class, 'show'])
    ->whereNumber('id')
    ->name('admin.productos.show');

Route::get('/admin/productos/crear', [AdminProductoController::class, 'create'])
    ->name('admin.productos.create');

Route::post('/admin/productos', [AdminProductoController::class, 'store'])
    ->name('admin.productos.store');

Route::get('/admin/productos/{id}/editar', [AdminProductoController::class, 'edit'])
    ->name('admin.productos.edit');

Route::put('/admin/productos/{id}', [AdminProductoController::class, 'update'])
    ->name('admin.productos.update');

Route::delete('/admin/productos/{id}', [AdminProductoController::class, 'destroy'])
    ->name('admin.productos.destroy');


foreach ([
    'roles',
    'administradores',
    'categorias',
    'presentaciones',
    'marcas',
    'direcciones',
    'metodos-pago',
    'productos-pedido',
    'repartidores',
    'entregas',
    'usuarios',
    'proveedores',
    'clientes',
    'pedidos',
] as $recurso) {

    // Consultar todos los registros
    Route::get("/admin/{$recurso}", function () use ($recurso) {
        return app(AdminResourceController::class)->index($recurso);
    })->name("admin.{$recurso}.index");

    // Consultar un registro
    Route::get("/admin/{$recurso}/{id}", function ($id) use ($recurso) {
        return app(AdminResourceController::class)->show($recurso, $id);
    })->whereNumber('id')->name("admin.{$recurso}.show");

    // Eliminar un registro
    Route::delete("/admin/{$recurso}/{id}", function ($id) use ($recurso) {
        return app(AdminResourceController::class)->destroy($recurso, $id);
    })->whereNumber('id')->name("admin.{$recurso}.destroy");

    // Los pedidos solamente permiten consultar y eliminar
    if ($recurso === 'pedidos') {
        continue;
    }

    // Mostrar formulario de registro
    Route::get("/admin/{$recurso}/crear", function () use ($recurso) {
        return app(AdminResourceController::class)->create($recurso);
    })->name("admin.{$recurso}.create");

    // Registrar
    Route::post("/admin/{$recurso}", function (Request $request) use ($recurso) {
        return app(AdminResourceController::class)->store($recurso, $request);
    })->name("admin.{$recurso}.store");

    // Mostrar formulario de edición
    Route::get("/admin/{$recurso}/{id}/editar", function ($id) use ($recurso) {
        return app(AdminResourceController::class)->edit($recurso, $id);
    })->whereNumber('id')->name("admin.{$recurso}.edit");

    // Actualización completa
    Route::put("/admin/{$recurso}/{id}", function (Request $request, $id) use ($recurso) {
        return app(AdminResourceController::class)->update($recurso, $request, $id);
    })->whereNumber('id')->name("admin.{$recurso}.update");

    // Actualización parcial
    Route::patch("/admin/{$recurso}/{id}", function (Request $request, $id) use ($recurso) {
        return app(AdminResourceController::class)->update($recurso, $request, $id);
    })->whereNumber('id')->name("admin.{$recurso}.patch");
}

Route::view('/inicio','layouts/app');
//Route::view('/clientes','/clientes/listado');
//Route::view('/admin/formulario', 'administradores.registro');
//Route::post('/admin/listado','administradores/listado');
//Route::view('/info-producto','/productos/detalle');

Route::controller(AdministradorController::class)->prefix('admin')->name('admin.')->group(function () {
    Route::get('/listar', 'listar')->name('listar');
    Route::get('/crear', 'vistaFormulario')->name('crear');
    Route::post('/guardar', 'registrar')->name('guardar');

    Route::get('/editar/{id}', function (Request $request, string $id) {
        $request->merge(['id' => $id]);

        return app(AdministradorController::class)->vistaEdicion($request);
    })->whereNumber('id')->name('editar');
    Route::get('/editar', 'vistaEdicion')->name('editar.legacy');

    Route::put('/actualizar/{id}', function (Request $request, string $id) {
        $request->merge(['id' => $id]);

        return app(AdministradorController::class)->actualizar($request);
    })->whereNumber('id')->name('actualizar');
    Route::put('/actualizar', 'actualizar')->name('actualizar.legacy');

    Route::get('/mostrar/{id}', function (Request $request, string $id) {
        $request->merge(['id' => $id]);

        return app(AdministradorController::class)->vistaMostrar($request);
    })->whereNumber('id')->name('mostrar');
    Route::get('/mostrar', 'vistaMostrar')->name('mostrar.legacy');

    Route::delete('/borrar/{id}', function (Request $request, string $id) {
        $request->merge(['id' => $id]);

        return app(AdministradorController::class)->borrar($request);
    })->whereNumber('id')->name('borrar');
    Route::delete('/borrar', 'borrar')->name('borrar.legacy');
});

foreach ([
    'categorias' => CategoriaController::class,
    'clientes' => ClienteController::class,
    'direcciones' => DireccionController::class,
    'entregas' => EntregaController::class,
    'marcas' => MarcaController::class,
    'metodos-pago' => MetodoPagoController::class,
    'pedidos' => PedidoController::class,
    'presentaciones' => PresentacionController::class,
    'productos' => ProductoController::class,
    'productos-pedido' => ProductoPedidoController::class,
    'repartidores' => RepartidorController::class,
    'roles' => RolController::class,
    'usuarios' => UserController::class,
] as $prefijo => $controlador) {
    Route::controller($controlador)->prefix($prefijo)->name($prefijo.'.')->group(function () use ($controlador) {
        Route::get('/', 'listar')->name('index');
        Route::get('/listar', 'listar')->name('listar');
        Route::get('/crear', 'vistaFormulario')->name('formulario');
        Route::post('/guardar', 'registrar')->name('guardar');
        Route::get('/editar/{id}', function (Request $request, string $id) use ($controlador) {
            $request->merge(['id' => $id]);

            return app($controlador)->vistaEdicion($request);
        })->whereNumber('id')->name('editar');
        Route::get('/editar', 'vistaEdicion')->name('editar.legacy');
        Route::put('/actualizar/{id}', function (Request $request, string $id) use ($controlador) {
            $request->merge(['id' => $id]);

            return app($controlador)->actualizar($request);
        })->whereNumber('id')->name('actualizar');
        Route::put('/actualizar', 'actualizar')->name('actualizar.legacy');
        Route::get('/mostrar/{id}', function (Request $request, string $id) use ($controlador) {
            $request->merge(['id' => $id]);

            return app($controlador)->vistaMostrar($request);
        })->whereNumber('id')->name('mostrar');
        Route::get('/mostrar', 'vistaMostrar')->name('mostrar.legacy');
        Route::delete('/borrar/{id}', function (Request $request, string $id) use ($controlador) {
            $request->merge(['id' => $id]);

            return app($controlador)->borrar($request);
        })->whereNumber('id')->name('borrar');
        Route::delete('/borrar', 'borrar')->name('borrar.legacy');
    });
}



Route::get('/ubicacion',[GeolocalizacionController::class,'obtenerUbicacion'])->name('ubicacion.obtener');
Route::get('/clima', [ClimaController::class, 'mostrar'])->name('clima.mostrar');
Route::get('/tipo-cambio', [TipoCambioController::class, 'mostrar'])->name('tipo-cambio.mostrar');

Route::get('/login',[LoginController::class,'mostrarLogin'])->name('login');
Route::post('/login',[LoginController::class,'login'])->name('login.procesar');
Route::post('/logout',[LoginController::class,'logout'])->name('logout');
Route::get('/dashboard', function () {return view('administrador.dashboard');
})->middleware('auth:admin');

Route::get('/auth/google',[GoogleController::class,'redirect'])->name('google.login');
Route::get('/auth/google/callback',[GoogleController::class,'callback'])->name('google.callback');
Route::get('/prueba-laravel', function(){
    return 'Laravel esta funcionando correctamente';
});
Route::get('/prueba-cloudinary', function () {
    return '
    <h2>Prueba de almacenamiento con Cloudinary</h2>
    <form method="POST" action="/prueba-cloudinary" enctype="multipart/form-data">
        '.csrf_field().'
        <input type="file" name="imagen" accept="image/*" required>
        <button type="submit">Subir imagen</button>
    </form>';
});

Route::post('/prueba-cloudinary', function (
    \Illuminate\Http\Request $request
) {
    $request->validate([
        'imagen' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
    ]);

    $url = app(\App\Services\CloudinaryImageService::class)
        ->subir($request->file('imagen'));

    return response(
        '<h2>Imagen subida correctamente</h2>
        <img src="'.e($url).'" style="max-width:300px">
        <p>URL pública:</p>
        <a href="'.e($url).'" target="_blank" rel="noopener noreferrer">'.e($url).'</a>',
        200
    );
});

Route::get('/catalogo', [CatalogoController::class, 'index'])->name('catalogo.index');

Route::get('/catalogo/{id}', [CatalogoController::class, 'detalle'])->name('catalogo.detalle');