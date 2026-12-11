<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProxyController;


// ==========================================
// PUBLIC ROUTES
// ==========================================

Route::post('/auth/login', [ProxyController::class, 'login']);


// ==========================================
// PROTECTED ROUTES
// ==========================================

Route::middleware('jwt')->group(function () {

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
    // PRODUCTS
    // ======================================

    Route::get('/products', [ProxyController::class, 'getProducts']);
    Route::post('/products', [ProxyController::class, 'createProduct']);
    Route::get('/products/{id}', [ProxyController::class, 'showProduct']);
    Route::put('/products/{id}', [ProxyController::class, 'updateProduct']);
    Route::patch('/products/{id}', [ProxyController::class, 'updateProduct']);
    Route::delete('/products/{id}', [ProxyController::class, 'deleteProduct']);


    // ======================================
    // PURCHASE
    // ======================================

    Route::any(
        '/suppliers/{any?}',
        [ProxyController::class, 'purchase']
    )->where('any', '.*');

    Route::any(
        '/purchase-orders/{any?}',
        [ProxyController::class, 'purchase']
    )->where('any', '.*');


    // ======================================
    // INVENTORY
    // ======================================

    Route::any(
        '/inventory/{any?}',
        [ProxyController::class, 'inventory']
    )->where('any', '.*');

    Route::any(
        '/movements/{any?}',
        [ProxyController::class, 'inventory']
    )->where('any', '.*');

    Route::get(
        '/products/{id}/movements',
        [ProxyController::class, 'inventory']
    );


    // ======================================
    // NOTIFICATIONS
    // ======================================

    Route::any(
        '/notifications/{any?}',
        [ProxyController::class, 'notifications']
    )->where('any', '.*');


    // ======================================
    // CATEGORIES
    // ======================================

    Route::get('/categories', [ProxyController::class, 'getCategories']);
    Route::post('/categories', [ProxyController::class, 'createCategory']);
    Route::put('/categories/{id}', [ProxyController::class, 'updateCategory']);
    Route::patch('/categories/{id}', [ProxyController::class, 'updateCategory']);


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
