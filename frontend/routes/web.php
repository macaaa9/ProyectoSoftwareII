<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportesController;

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

    // Productos
    Route::get('/products', [ProductController::class, 'index'])
        ->name('products.index');

    // Inventario (ms-reportes) y kardex (ms-auditoria)
    Route::get('/existencias', [ReportesController::class, 'existencias'])
        ->name('reportes.existencias');

    Route::get('/kardex', [ReportesController::class, 'auditoria'])
        ->name('reportes.auditoria');

    // Cerrar sesión
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

});
