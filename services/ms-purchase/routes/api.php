<?php

use App\Http\Controllers\OrderStockController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

Route::apiResource('suppliers', SupplierController::class);
Route::post('/suppliers/{supplier}/products', [SupplierController::class, 'attachProducts']);

Route::get('/purchase-orders', [PurchaseOrderController::class, 'index']);
Route::post('/purchase-orders', [PurchaseOrderController::class, 'store']);
Route::get('/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'show']);
Route::patch('/purchase-orders/{purchaseOrder}/status', [PurchaseOrderController::class, 'updateStatus']);

// Recepción de mercancía (RF06) y devoluciones a proveedor (RF13): mueven el stock en ms-inventory
Route::post('/purchase-orders/{purchaseOrder}/receipts', [OrderStockController::class, 'receive']);
Route::post('/purchase-orders/{purchaseOrder}/returns', [OrderStockController::class, 'returnToSupplier']);
Route::post('/purchase-orders/{purchaseOrder}/confirm-pending', [OrderStockController::class, 'confirmPending']);

// Documentación de la API (RNF08). El gateway la publica en /api/purchase/docs
Route::get('/docs', fn () => response()->file(resource_path('docs/docs.html')));
Route::get('/openapi.yaml', fn () => response()->file(resource_path('docs/openapi.yaml'), ['Content-Type' => 'application/yaml']));
