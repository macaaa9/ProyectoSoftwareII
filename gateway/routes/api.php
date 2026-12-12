<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProxyController;


// ==========================================
// PUBLIC ROUTES
// ==========================================

Route::post('/auth/login', [ProxyController::class, 'login']);
Route::post('/auth/forgot-password', [ProxyController::class, 'auth']);
Route::post('/auth/reset-password', [ProxyController::class, 'auth']);

// Documentacion de las API (RNF08). La de auditoria y reportes esta en RUTAS_PUBLICAS de JwtMiddleware
Route::get('/docs', [ProxyController::class, 'docsIndex']);
Route::get('/{servicio}/{archivo}', [ProxyController::class, 'docs'])
    ->whereIn('servicio', ['identity', 'catalog', 'inventory', 'purchase', 'notifications'])
    ->whereIn('archivo', ['docs', 'openapi.yaml']);


// ==========================================
// PROTECTED ROUTES
// ==========================================

Route::middleware('jwt')->group(function () {

    // Sesion y contrasena propias (RF08): cualquier usuario autenticado
    Route::post('/auth/logout', [ProxyController::class, 'auth']);
    Route::put('/auth/password', [ProxyController::class, 'auth']);

    // ======================================
    // ADMINISTRACION: usuarios y roles (RF07)
    // Solo el rol Administrator; los demas roles reciben 403.
    // ======================================

    Route::middleware('jwt:Administrator')->group(function () {

        // ======================================
        // ROLES
        // ======================================

        Route::get('/roles', [ProxyController::class, 'getRoles']);
        Route::post('/roles', [ProxyController::class, 'createRole']);
        Route::get('/roles/{id}', [ProxyController::class, 'showRole']);
        Route::put('/roles/{id}', [ProxyController::class, 'updateRole']);
        Route::delete('/roles/{id}', [ProxyController::class, 'deleteRole']);


        // ======================================
        // USERS
        // ======================================

        Route::get('/users', [ProxyController::class, 'getUsers']);
        Route::post('/users', [ProxyController::class, 'createUser']);
        Route::get('/users/{id}', [ProxyController::class, 'showUser']);
        Route::put('/users/{id}', [ProxyController::class, 'updateUser']);
        Route::delete('/users/{id}', [ProxyController::class, 'deleteUser']);

    });


    // ======================================
    // CONSULTAS: cualquier usuario autenticado
    // ======================================

    Route::get('/products', [ProxyController::class, 'getProducts']);
    Route::get('/products/{id}', [ProxyController::class, 'showProduct']);
    Route::get('/products/{id}/movements', [ProxyController::class, 'inventory']);

    Route::get('/categories', [ProxyController::class, 'getCategories']);
    Route::get('/categories/{id}', [ProxyController::class, 'showCategory']);

    Route::get('/suppliers/{any?}', [ProxyController::class, 'purchase'])->where('any', '.*');
    Route::get('/purchase-orders/{any?}', [ProxyController::class, 'purchase'])->where('any', '.*');

    Route::get('/inventory/{any?}', [ProxyController::class, 'inventory'])->where('any', '.*');
    Route::get('/warehouses/{any?}', [ProxyController::class, 'inventory'])->where('any', '.*');
    Route::get('/movements/{any?}', [ProxyController::class, 'inventory'])->where('any', '.*');

    // Es una consulta, aunque use POST para enviar la lista de productos
    Route::post('/inventory/check-availability', [ProxyController::class, 'inventory']);

    Route::get('/notifications/{any?}', [ProxyController::class, 'notifications'])->where('any', '.*');


    // ======================================
    // OPERACION DIARIA: cualquier usuario autenticado
    // El rol Seller registra movimientos de stock (RF04) y marca avisos como leidos
    // ======================================

    Route::post('/inventory/{productId}/movements', [ProxyController::class, 'inventory']);
    Route::post('/inventory/{productId}/transfers', [ProxyController::class, 'inventory']);
    Route::patch('/notifications/{id}/read', [ProxyController::class, 'notifications']);


    // ======================================
    // ADMINISTRACION: solo el rol Administrator (RF07); los demas roles reciben 403
    // Va despues de las rutas anteriores: Laravel usa la primera que coincide
    // ======================================

    Route::middleware('jwt:Administrator')->group(function () {

        Route::post('/products', [ProxyController::class, 'createProduct']);
        Route::put('/products/{id}', [ProxyController::class, 'updateProduct']);
        Route::patch('/products/{id}', [ProxyController::class, 'updateProduct']);
        Route::delete('/products/{id}', [ProxyController::class, 'deleteProduct']);

        Route::post('/categories', [ProxyController::class, 'createCategory']);
        Route::put('/categories/{id}', [ProxyController::class, 'updateCategory']);
        Route::patch('/categories/{id}', [ProxyController::class, 'updateCategory']);
        Route::delete('/categories/{id}', [ProxyController::class, 'deleteCategory']);

        $escritura = ['POST', 'PUT', 'PATCH', 'DELETE'];

        Route::match($escritura, '/suppliers/{any?}', [ProxyController::class, 'purchase'])->where('any', '.*');
        Route::match($escritura, '/purchase-orders/{any?}', [ProxyController::class, 'purchase'])->where('any', '.*');

        // Alta en inventario y parametros (stock minimo, ubicacion)
        Route::match($escritura, '/inventory/{any?}', [ProxyController::class, 'inventory'])->where('any', '.*');

        Route::match($escritura, '/warehouses/{any?}', [ProxyController::class, 'inventory'])->where('any', '.*');

        Route::match($escritura, '/notifications/{any?}', [ProxyController::class, 'notifications'])->where('any', '.*');

    });


    // ======================================
    // AUDITORIA - FLASK
    // ======================================

    Route::any(
        '/auditoria/{any?}',
        [ProxyController::class, 'audit']
    )->where('any', '.*');


    // ======================================
    // REPORTES - FLASK
    // ======================================

    Route::any(
        '/reportes/{any?}',
        [ProxyController::class, 'reports']
    )->where('any', '.*');

});
