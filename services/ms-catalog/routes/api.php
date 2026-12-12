<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;


Route::apiResource('products', ProductController::class);
Route::apiResource('categories', CategoryController::class)->only(['index', 'store', 'update']);

// Documentación de la API (RNF08). El gateway la publica en /api/catalog/docs
Route::get('/docs', fn () => response()->file(resource_path('docs/docs.html')));
Route::get('/openapi.yaml', fn () => response()->file(resource_path('docs/openapi.yaml'), ['Content-Type' => 'application/yaml']));
