<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'pages.home')->name('home');
Route::view('/nosotros', 'pages.about')->name('about');
Route::get('/catalogo', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/catalogo/{id}', [CatalogController::class, 'show'])
    ->whereNumber('id')
    ->name('catalog.show');
Route::view('/contacto', 'pages.contact')->name('contact');

Route::prefix('carrito')->name('cart.')->controller(CartController::class)->group(function () {
    Route::get('/', 'index')->block()->name('index');
    Route::post('/productos/{id}', 'store')->where('id', '[1-9][0-9]*')->block()->name('store');
    Route::patch('/productos/{id}', 'update')->where('id', '[1-9][0-9]*')->block()->name('update');
    Route::delete('/productos/{id}', 'remove')->where('id', '[1-9][0-9]*')->block()->name('remove');
    Route::post('/vaciar', 'clear')->block()->name('clear');
});
