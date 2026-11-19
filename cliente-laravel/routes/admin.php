<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ResourceController;
use App\Http\Middleware\RequireAdminToken;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/inicio');
    Route::get('login', [AuthController::class, 'login'])->name('login');
    Route::post('login', [AuthController::class, 'authenticate'])->middleware('throttle:10,1')->name('autenticar');
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware(RequireAdminToken::class)->group(function () {
        Route::view('inicio', 'admin.inicio')->name('inicio');

        foreach (['administradores', 'productos', 'proveedores', 'clientes', 'pedidos'] as $resource) {
            Route::get($resource, [ResourceController::class, 'index'])
                ->defaults('resource', $resource)->name("{$resource}.index");
            Route::get("{$resource}/{id}", [ResourceController::class, 'show'])->whereNumber('id')
                ->defaults('resource', $resource)->name("{$resource}.show");
            Route::delete("{$resource}/{id}", [ResourceController::class, 'destroy'])->whereNumber('id')
                ->defaults('resource', $resource)->name("{$resource}.destroy");

            if ($resource === 'pedidos') {
                continue;
            }

            Route::get("{$resource}/crear", [ResourceController::class, 'create'])
                ->defaults('resource', $resource)->name("{$resource}.create");
            Route::post($resource, [ResourceController::class, 'store'])
                ->defaults('resource', $resource)->name("{$resource}.store");
            Route::get("{$resource}/{id}/editar", [ResourceController::class, 'edit'])->whereNumber('id')
                ->defaults('resource', $resource)->name("{$resource}.edit");
            Route::match(['put', 'patch'], "{$resource}/{id}", [ResourceController::class, 'update'])->whereNumber('id')
                ->defaults('resource', $resource)->name("{$resource}.update");
        }
    });
});
