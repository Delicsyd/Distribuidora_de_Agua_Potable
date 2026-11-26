<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\CustomerPaymentController;
use App\Http\Middleware\RequireCustomerToken;
use Illuminate\Support\Facades\Route;

Route::prefix('cliente')->name('cliente.')->controller(CustomerController::class)->group(function () {
    Route::get('/login', 'login')->name('login');
    Route::post('/login', 'authenticate')->middleware('throttle:10,1')->block()->name('login.store');
    Route::get('/registro', 'register')->name('register');
    Route::post('/registro', 'store')->middleware('throttle:5,1')->block()->name('register.store');
    Route::post('/logout', 'logout')->block()->name('logout');

    Route::middleware(RequireCustomerToken::class)->group(function () {
        Route::get('/perfil', 'profile')->block()->name('profile');
        Route::patch('/perfil', 'update')->block()->name('profile.update');
        Route::post('/perfil/imagen', 'updateImage')->block(35)->name('profile.image');
        Route::put('/perfil/contrasena', 'updatePassword')->block()->name('password.update');
        Route::get('/pedidos/confirmar', [CustomerOrderController::class, 'confirm'])->block(25, 30)->name('orders.confirm');
        Route::post('/pedidos', [CustomerOrderController::class, 'store'])->block(25, 30)->name('orders.store');
        Route::get('/pedidos', [CustomerOrderController::class, 'index'])->block(20, 30)->name('orders.index');
        Route::get('/pedidos/{id}', [CustomerOrderController::class, 'show'])->whereNumber('id')->block(20, 30)->name('orders.show');
        Route::post('/pedidos/{id}/cancelacion', [CustomerOrderController::class, 'cancel'])->whereNumber('id')->block(20)->name('orders.cancel');
        Route::prefix('/pedidos/{id}/pago')->whereNumber('id')->name('payments.')->controller(CustomerPaymentController::class)->group(function () {
            Route::get('/', 'show')->name('show');
            Route::post('/paypal', 'start')->block(60, 45)->name('start');
            Route::get('/retorno', 'returned')->name('return');
            Route::get('/salida', 'left')->name('left');
            Route::post('/capturar', 'capture')->block(60, 45)->name('capture');
        });
    });
});
