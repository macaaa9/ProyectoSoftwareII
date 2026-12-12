<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\StockMovementController;

Route::get('/health', function () {
    return response()->json([
        'service' => 'ms-inventory',
        'status' => 'ok'
    ]);
});

// Inventario
Route::get('/inventory', [InventoryController::class, 'index']);

Route::post('/inventory', [InventoryController::class, 'store']);

Route::get('/inventory/low-stock', [InventoryController::class, 'lowStock']);

Route::get('/inventory/replenishment', [InventoryController::class, 'replenishment']);

Route::post('/inventory/check-availability', [
    InventoryController::class,
    'checkAvailability'
]);

// Recepciones de compra y devoluciones a proveedor, pedidas por ms-purchase
Route::post('/inventory/operations', [InventoryController::class, 'applyOperation']);

Route::get('/inventory/{productId}', [
    InventoryController::class,
    'show'
]);

Route::put('/inventory/{productId}', [
    InventoryController::class,
    'update'
]);

Route::post('/inventory/{productId}/movements', [
    InventoryController::class,
    'moveStock'
]);

// Movimientos
Route::get('/movements', [StockMovementController::class, 'index']);

Route::get('/movements/{id}', [StockMovementController::class, 'show']);

Route::get('/products/{productId}/movements', [
    StockMovementController::class,
    'byProduct'
]);

// Documentación de la API (RNF08). El gateway la publica en /api/inventory/docs
Route::get('/docs', fn () => response()->file(resource_path('docs/docs.html')));
Route::get('/openapi.yaml', fn () => response()->file(resource_path('docs/openapi.yaml'), ['Content-Type' => 'application/yaml']));
