<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportesController;
use App\Http\Controllers\UserController;

// Ruta principal
Route::get('/', function () {
    return redirect()->route('dashboard');
});

// Rutas para usuarios no autenticados
Route::middleware('guest')->group(function () {

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.authenticate');

});

// Rutas protegidas por sesión
Route::middleware(\App\Http\Middleware\EnsureApiToken::class)->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    // Productos (la ruta /products/create va antes de /products/{id})
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::get('/products/{id}', [ProductController::class, 'show'])->whereNumber('id')->name('products.show');
    Route::get('/products/{id}/edit', [ProductController::class, 'edit'])->whereNumber('id')->name('products.edit');
    Route::put('/products/{id}', [ProductController::class, 'update'])->whereNumber('id')->name('products.update');
    Route::delete('/products/{id}', [ProductController::class, 'destroy'])->whereNumber('id')->name('products.destroy');
    Route::post('/products/{id}/activar', [ProductController::class, 'activate'])->whereNumber('id')->name('products.activate');

    // Inventario de un producto: alta, parametros y movimientos de stock
    Route::post('/products/{id}/inventario', [ProductController::class, 'registerInventory'])->whereNumber('id')->name('products.inventory.store');
    Route::put('/products/{id}/inventario', [ProductController::class, 'updateInventory'])->whereNumber('id')->name('products.inventory.update');
    Route::post('/products/{id}/stock', [ProductController::class, 'moveStock'])->whereNumber('id')->name('products.stock');

    // Categorias
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::get('/categories/{id}/edit', [CategoryController::class, 'edit'])->whereNumber('id')->name('categories.edit');
    Route::put('/categories/{id}', [CategoryController::class, 'update'])->whereNumber('id')->name('categories.update');

    // Inventario (ms-reportes) y kardex (ms-auditoria)
    Route::get('/existencias', [ReportesController::class, 'existencias'])
        ->name('reportes.existencias');

    Route::get('/kardex', [ReportesController::class, 'auditoria'])
        ->name('reportes.auditoria');

    // Administracion de usuarios (solo Administrator)
    Route::middleware(\App\Http\Middleware\EnsureAdmin::class)->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{id}/edit', [UserController::class, 'edit'])->whereNumber('id')->name('users.edit');
        Route::put('/users/{id}', [UserController::class, 'update'])->whereNumber('id')->name('users.update');
        Route::delete('/users/{id}', [UserController::class, 'destroy'])->whereNumber('id')->name('users.destroy');
    });

    // Cerrar sesión
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

});
