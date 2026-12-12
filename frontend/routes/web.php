<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BodegaController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrdenController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\ReportesController;
use App\Http\Controllers\ReposicionController;
use App\Http\Controllers\RoleController;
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

    // Recuperacion de contrasena (RF08): pedir el codigo por correo y usarlo
    Route::get('/recuperar', [PasswordController::class, 'request'])->name('password.request');
    Route::post('/recuperar', [PasswordController::class, 'send'])->name('password.send');
    Route::get('/recuperar/codigo', [PasswordController::class, 'reset'])->name('password.reset');
    Route::post('/recuperar/codigo', [PasswordController::class, 'store'])->name('password.store');

});

// Rutas protegidas por sesión
Route::middleware(\App\Http\Middleware\EnsureApiToken::class)->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    // Productos
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/{id}', [ProductController::class, 'show'])->whereNumber('id')->name('products.show');

    // Movimientos de stock de un producto
    Route::post('/products/{id}/stock', [ProductController::class, 'moveStock'])->whereNumber('id')->name('products.stock');
    Route::post('/products/{id}/traslado', [ProductController::class, 'transferStock'])->whereNumber('id')->name('products.transfer');

    // Bodegas (ms-inventory)
    Route::get('/bodegas', [BodegaController::class, 'index'])->name('bodegas.index');
    Route::get('/bodegas/{id}', [BodegaController::class, 'show'])->whereNumber('id')->name('bodegas.show');

    // Categorias
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');

    // Inventario (ms-reportes) y kardex (ms-auditoria)
    Route::get('/existencias', [ReportesController::class, 'existencias'])
        ->name('reportes.existencias');

    Route::get('/reposicion', [ReposicionController::class, 'index'])
        ->name('reposicion.index');

    // Compras (ms-purchase)
    Route::get('/proveedores', [ProveedorController::class, 'index'])->name('proveedores.index');
    Route::get('/proveedores/{id}', [ProveedorController::class, 'show'])->whereNumber('id')->name('proveedores.show');
    Route::get('/ordenes', [OrdenController::class, 'index'])->name('ordenes.index');
    Route::get('/ordenes/{id}', [OrdenController::class, 'show'])->whereNumber('id')->name('ordenes.show');

    Route::get('/kardex', [ReportesController::class, 'auditoria'])
        ->name('reportes.auditoria');

    // Administracion (solo Administrator). El gateway tambien lo exige: responde 403 a los demas roles.
    Route::middleware(\App\Http\Middleware\EnsureAdmin::class)->group(function () {
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{id}/edit', [ProductController::class, 'edit'])->whereNumber('id')->name('products.edit');
        Route::put('/products/{id}', [ProductController::class, 'update'])->whereNumber('id')->name('products.update');
        Route::delete('/products/{id}', [ProductController::class, 'destroy'])->whereNumber('id')->name('products.destroy');
        Route::post('/products/{id}/activar', [ProductController::class, 'activate'])->whereNumber('id')->name('products.activate');
        Route::post('/products/{id}/inventario', [ProductController::class, 'registerInventory'])->whereNumber('id')->name('products.inventory.store');
        Route::put('/products/{id}/inventario', [ProductController::class, 'updateInventory'])->whereNumber('id')->name('products.inventory.update');

        Route::post('/bodegas', [BodegaController::class, 'store'])->name('bodegas.store');
        Route::get('/bodegas/{id}/edit', [BodegaController::class, 'edit'])->whereNumber('id')->name('bodegas.edit');
        Route::put('/bodegas/{id}', [BodegaController::class, 'update'])->whereNumber('id')->name('bodegas.update');
        Route::delete('/bodegas/{id}', [BodegaController::class, 'destroy'])->whereNumber('id')->name('bodegas.destroy');
        Route::post('/bodegas/{id}/activar', [BodegaController::class, 'activate'])->whereNumber('id')->name('bodegas.activate');

        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{id}/edit', [CategoryController::class, 'edit'])->whereNumber('id')->name('categories.edit');
        Route::put('/categories/{id}', [CategoryController::class, 'update'])->whereNumber('id')->name('categories.update');
        Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->whereNumber('id')->name('categories.destroy');

        Route::post('/proveedores', [ProveedorController::class, 'store'])->name('proveedores.store');
        Route::get('/proveedores/{id}/edit', [ProveedorController::class, 'edit'])->whereNumber('id')->name('proveedores.edit');
        Route::put('/proveedores/{id}', [ProveedorController::class, 'update'])->whereNumber('id')->name('proveedores.update');
        Route::delete('/proveedores/{id}', [ProveedorController::class, 'destroy'])->whereNumber('id')->name('proveedores.destroy');
        Route::post('/proveedores/{id}/activar', [ProveedorController::class, 'activate'])->whereNumber('id')->name('proveedores.activate');
        Route::post('/proveedores/{id}/productos', [ProveedorController::class, 'attachProduct'])->whereNumber('id')->name('proveedores.products.attach');
        Route::delete('/proveedores/{id}/productos/{producto}', [ProveedorController::class, 'detachProduct'])->whereNumber(['id', 'producto'])->name('proveedores.products.detach');

        Route::get('/ordenes/create', [OrdenController::class, 'create'])->name('ordenes.create');
        Route::post('/ordenes', [OrdenController::class, 'store'])->name('ordenes.store');
        Route::post('/ordenes/{id}/estado', [OrdenController::class, 'updateStatus'])->whereNumber('id')->name('ordenes.status');
        Route::post('/ordenes/{id}/recepcion', [OrdenController::class, 'receive'])->whereNumber('id')->name('ordenes.receive');
        Route::post('/ordenes/{id}/devolucion', [OrdenController::class, 'returnToSupplier'])->whereNumber('id')->name('ordenes.return');
        Route::post('/ordenes/{id}/confirmar', [OrdenController::class, 'confirmPending'])->whereNumber('id')->name('ordenes.confirm');

        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::get('/roles/{id}/edit', [RoleController::class, 'edit'])->whereNumber('id')->name('roles.edit');
        Route::put('/roles/{id}', [RoleController::class, 'update'])->whereNumber('id')->name('roles.update');
        Route::delete('/roles/{id}', [RoleController::class, 'destroy'])->whereNumber('id')->name('roles.destroy');

        Route::post('/users/{id}/estado', [UserController::class, 'updateStatus'])->whereNumber('id')->name('users.status');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{id}/edit', [UserController::class, 'edit'])->whereNumber('id')->name('users.edit');
        Route::put('/users/{id}', [UserController::class, 'update'])->whereNumber('id')->name('users.update');
        Route::delete('/users/{id}', [UserController::class, 'destroy'])->whereNumber('id')->name('users.destroy');
    });

    // Cambiar la contraseña propia (RF08)
    Route::get('/contrasena', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/contrasena', [PasswordController::class, 'update'])->name('password.update');

    // Cerrar sesión
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

});
