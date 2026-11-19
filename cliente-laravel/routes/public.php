<?php

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'pages.home')->name('home');
Route::view('/nosotros', 'pages.about')->name('about');
Route::get('/catalogo', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/catalogo/{id}', [CatalogController::class, 'show'])
    ->whereNumber('id')
    ->name('catalog.show');
Route::view('/contacto', 'pages.contact')->name('contact');
