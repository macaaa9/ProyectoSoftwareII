<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);

Route::middleware('jwt')->group(function () {
    Route::get('/auth/session', [AuthController::class, 'session']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::put('/auth/password', [AuthController::class, 'changePassword']);
});


Route::apiResource('roles', RoleController::class);
Route::apiResource('users', UserController::class);

// Documentación de la API (RNF08). El gateway la publica en /api/identity/docs
Route::get('/docs', fn () => response()->file(resource_path('docs/docs.html')));
Route::get('/openapi.yaml', fn () => response()->file(resource_path('docs/openapi.yaml'), ['Content-Type' => 'application/yaml']));
