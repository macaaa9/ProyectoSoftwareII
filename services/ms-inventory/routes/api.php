<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\WarehouseController;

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

// Traslado entre bodegas
Route::post('/inventory/{productId}/transfers', [InventoryController::class, 'transfer']);

// Bodegas
Route::get('/warehouses', [WarehouseController::class, 'index']);
Route::post('/warehouses', [WarehouseController::class, 'store']);
Route::get('/warehouses/{id}', [WarehouseController::class, 'show'])->whereNumber('id');
Route::put('/warehouses/{id}', [WarehouseController::class, 'update'])->whereNumber('id');
Route::delete('/warehouses/{id}', [WarehouseController::class, 'destroy'])->whereNumber('id');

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
