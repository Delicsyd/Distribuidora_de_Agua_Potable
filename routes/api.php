<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogoApiController;
use App\Http\Controllers\Api\CrudController;
use App\Http\Controllers\Api\CustomerAccountController;
use App\Http\Controllers\Api\CustomerOrderController;
use App\Http\Controllers\Api\CustomerPaymentController;
use App\Http\Middleware\RequireCustomerBearer;
use Illuminate\Support\Facades\Route;

// Ruta pública para iniciar sesión
Route::post('/login', [AuthController::class, 'login']);

Route::prefix('clientes')->name('api.customer.')->controller(CustomerAccountController::class)->group(function () {
    Route::post('/registro', 'register')->middleware('throttle:5,1')->name('register');
    Route::post('/login', 'login')->middleware('throttle:10,1')->name('login');

    Route::middleware(['auth:customer_api', RequireCustomerBearer::class])->group(function () {
        Route::get('/perfil', 'profile')->name('profile');
        Route::patch('/perfil', 'update')->name('profile.update');
        Route::post('/perfil/imagen', 'updateImage')->name('profile.image');
        Route::put('/perfil/contrasena', 'updatePassword')->middleware('throttle:10,1')->name('password.update');
        Route::post('/logout', 'logout')->name('logout');
        Route::post('/pedidos', [CustomerOrderController::class, 'store'])->name('orders.store');
        Route::get('/pedidos', [CustomerOrderController::class, 'index'])->name('orders.index');
        Route::get('/pedidos/{id}', [CustomerOrderController::class, 'show'])->whereNumber('id')->name('orders.show');
        Route::post('/pedidos/{id}/cancelacion', [CustomerOrderController::class, 'cancel'])->whereNumber('id')->name('orders.cancel');
        Route::get('/metodos-pago', [CustomerOrderController::class, 'paymentMethods'])->name('payment-methods');
        Route::post('/pedidos/{id}/pago/paypal', [CustomerPaymentController::class, 'start'])->whereNumber('id')->name('payments.start');
        Route::post('/pedidos/{id}/pago/paypal/capturar', [CustomerPaymentController::class, 'capture'])->whereNumber('id')->name('payments.capture');
        Route::get('/pedidos/{id}/pago', [CustomerPaymentController::class, 'show'])->whereNumber('id')->name('payments.show');
    });
});

Route::prefix('catalogo/productos')->name('api.catalogo.productos.')->group(function () {
    Route::get('/', [CatalogoApiController::class, 'index'])->name('index');
    Route::get('/{id}', [CatalogoApiController::class, 'show'])->whereNumber('id')->name('show');
});

// Rutas protegidas: requieren un token de administrador
Route::middleware(['auth:admin_api', 'admin.active', 'abilities:admin'])->group(function () {

    // Autenticación
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Operaciones CRUD protegidas
    Route::name('api.')->group(function () {
        Route::apiResource('roles', CrudController::class);
        Route::apiResource('administradores', CrudController::class);
        Route::apiResource('categorias', CrudController::class);
        Route::apiResource('presentaciones', CrudController::class);
        Route::apiResource('marcas', CrudController::class);
        Route::apiResource('productos', CrudController::class);
        Route::apiResource('clientes', CrudController::class)->where(['cliente' => '[0-9]+']);
        Route::apiResource('direcciones', CrudController::class);
        Route::apiResource('metodos-pago', CrudController::class);
        Route::get('pedidos', [CrudController::class, 'index'])->name('pedidos.index');
        Route::get('pedidos/{id}', [CrudController::class, 'show'])
            ->whereNumber('id')
            ->name('pedidos.show');
        Route::delete('pedidos/{id}', [CrudController::class, 'destroy'])
            ->whereNumber('id')
            ->name('pedidos.destroy');
        Route::apiResource('productos-pedido', CrudController::class);
        Route::apiResource('repartidores', CrudController::class);
        Route::apiResource('proveedores', CrudController::class);
        Route::apiResource('entregas', CrudController::class);
        Route::apiResource('usuarios', CrudController::class);
    });
});
