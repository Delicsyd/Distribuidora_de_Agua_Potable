<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\ClimaController;
use App\Http\Controllers\GeolocalizacionController;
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

        Route::post('/login', 'autenticar')
            ->middleware('throttle:10,1')
            ->name('autenticar');

        Route::post('/logout', 'logout')
            ->middleware(['auth:admin', 'admin.active'])
            ->name('logout');

        Route::get('/', function () {
            return view('admin.inicio');
        })->middleware(['auth:admin', 'admin.active'])->name('inicio');

    });

Route::middleware(['auth:admin', 'admin.active'])->group(function () {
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
});

Route::middleware(['auth:admin', 'admin.active'])->group(function () {
    Route::redirect('/admin/listar', '/admin/administradores')->name('admin.listar');
    Route::redirect('/admin/crear', '/admin/administradores/crear')->name('admin.crear');
    Route::get('/admin/editar/{id}', fn (string $id) => redirect()->route(
        'admin.administradores.edit',
        $id
    ))->whereNumber('id')->name('admin.editar');
    Route::get('/admin/mostrar/{id}', fn (string $id) => redirect()->route(
        'admin.administradores.show',
        $id
    ))->whereNumber('id')->name('admin.mostrar');

    Route::get('/productos', fn () => redirect()->route('admin.productos.index'))
        ->name('productos.legacy');
    Route::get('/clientes', fn () => redirect()->route('admin.clientes.index'))
        ->name('clientes.legacy');
    Route::get('/pedidos', fn () => redirect()->route('admin.pedidos.index'))
        ->name('pedidos.legacy');
    Route::get('/inicio', fn () => redirect()->route('admin.inicio'))
        ->name('inicio');
    Route::get('/dashboard', fn () => redirect()->route('admin.inicio'))
        ->name('dashboard');
});

foreach ([
    'categorias',
    'direcciones',
    'entregas',
    'marcas',
    'metodos-pago',
    'presentaciones',
    'productos-pedido',
    'repartidores',
    'roles',
    'usuarios',
] as $recurso) {
    Route::middleware(['auth:admin', 'admin.active'])
        ->prefix($recurso)->name($recurso.'.')->group(function () use ($recurso) {
        Route::get('/', function () use ($recurso) {
            return app(AdminResourceController::class)->index($recurso);
        })->name('index');
        Route::get('/listar', function () use ($recurso) {
            return app(AdminResourceController::class)->index($recurso);
        })->name('listar');
        Route::get('/mostrar/{id}', function (string $id) use ($recurso) {
            return app(AdminResourceController::class)->show($recurso, (int) $id);
        })->whereNumber('id')->name('mostrar');
        Route::get('/mostrar', function (Request $request) use ($recurso) {
            $id = $request->validate(['id' => ['required', 'integer', 'min:1']])['id'];

            return app(AdminResourceController::class)->show($recurso, (int) $id);
        })->name('mostrar.legacy');
        Route::delete('/borrar/{id}', function (string $id) use ($recurso) {
            return app(AdminResourceController::class)->destroy($recurso, (int) $id);
        })->whereNumber('id')->name('borrar');
        Route::delete('/borrar', function (Request $request) use ($recurso) {
            $id = $request->validate(['id' => ['required', 'integer', 'min:1']])['id'];

            return app(AdminResourceController::class)->destroy($recurso, (int) $id);
        })->name('borrar.legacy');

        Route::get('/crear', function () use ($recurso) {
            return app(AdminResourceController::class)->create($recurso);
        })->name('formulario');
        Route::post('/guardar', function (Request $request) use ($recurso) {
            return app(AdminResourceController::class)->store($recurso, $request);
        })->name('guardar');
        Route::get('/editar/{id}', function (string $id) use ($recurso) {
            return app(AdminResourceController::class)->edit($recurso, (int) $id);
        })->whereNumber('id')->name('editar');
        Route::get('/editar', function (Request $request) use ($recurso) {
            $id = $request->validate(['id' => ['required', 'integer', 'min:1']])['id'];

            return app(AdminResourceController::class)->edit($recurso, (int) $id);
        })->name('editar.legacy');
        Route::put('/actualizar/{id}', function (Request $request, string $id) use ($recurso) {
            return app(AdminResourceController::class)->update($recurso, $request, (int) $id);
        })->whereNumber('id')->name('actualizar');
        Route::put('/actualizar', function (Request $request) use ($recurso) {
            $id = $request->validate(['id' => ['required', 'integer', 'min:1']])['id'];

            return app(AdminResourceController::class)->update($recurso, $request, (int) $id);
        })->name('actualizar.legacy');
    });
}



Route::get('/ubicacion',[GeolocalizacionController::class,'obtenerUbicacion'])->name('ubicacion.obtener');
Route::get('/clima', [ClimaController::class, 'mostrar'])->name('clima.mostrar');
Route::get('/tipo-cambio', [TipoCambioController::class, 'mostrar'])->name('tipo-cambio.mostrar');

Route::get('/login', fn () => redirect()->route('admin.login'))->name('login');
Route::post('/login', [AdminAuthController::class, 'autenticar'])
    ->middleware('throttle:10,1')
    ->name('login.procesar');
Route::post('/logout', [AdminAuthController::class, 'logout'])
    ->middleware(['auth:admin', 'admin.active'])
    ->name('logout');

Route::get('/cliente/login', [GoogleController::class, 'login'])->name('cliente.login');
Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.login');
Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');
Route::post('/cliente/logout', [GoogleController::class, 'logout'])
    ->middleware('auth:cliente')
    ->name('cliente.logout');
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
})->middleware(['auth:admin', 'admin.active']);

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
})->middleware(['auth:admin', 'admin.active']);

Route::get('/catalogo', [CatalogoController::class, 'index'])->name('catalogo.index');

Route::get('/catalogo/{id}', [CatalogoController::class, 'detalle'])->name('catalogo.detalle');