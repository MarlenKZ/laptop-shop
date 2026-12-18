<?php

use App\Http\Controllers\Api\Admin\AdminDashboardController;
use App\Http\Controllers\Api\Admin\AdminCategoryController;
use App\Http\Controllers\Api\Admin\AdminAttributeController;
use App\Http\Controllers\Api\Admin\AdminProductController;
use App\Http\Controllers\Api\Public\CatalogController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Проверка текущей сессии для админки (работает через web-сессию Fortify)
Route::middleware('web')->get('/auth-check', function (Request $request) {
    return response()->json([
        'authenticated' => auth()->check(),
        'user' => auth()->user(),
    ]);
});

// Публичное API витрины
Route::prefix('public')->group(function () {
    Route::get('/layout', [CatalogController::class, 'layoutData']);
    Route::get('/products', [CatalogController::class, 'products']);
    Route::get('/products/{slug}', [CatalogController::class, 'productShow']);
    Route::get('/categories/{slug}/filters', [CatalogController::class, 'categoryFilters']);
});

Route::middleware(['web', 'auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/stats', [AdminDashboardController::class, 'stats']);
    Route::get('/settings', [AdminDashboardController::class, 'getSettings']);
    Route::put('/settings', [AdminDashboardController::class, 'updateSettings']);
    Route::get('/categories', [AdminCategoryController::class, 'index']);
    Route::post('/categories', [AdminCategoryController::class, 'store']);
    Route::put('/categories/{category}', [AdminCategoryController::class, 'update']);
    Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy']);
    Route::get('/attributes', [AdminAttributeController::class, 'index']);
    Route::post('/attributes', [AdminAttributeController::class, 'store']);
    Route::put('/attributes/{attribute}', [AdminAttributeController::class, 'update']);
    Route::delete('/attributes/{attribute}', [AdminAttributeController::class, 'destroy']);
    Route::get('/products', [AdminProductController::class, 'index']);
    Route::post('/products', [AdminProductController::class, 'store']);
    Route::post('/products/{product}', [AdminProductController::class, 'update']);
    Route::patch('/products/{product}/status', [AdminProductController::class, 'updateStatus']);
    Route::post('/products/{product}/duplicate', [AdminProductController::class, 'duplicate']);
    Route::delete('/products/{product}', [AdminProductController::class, 'destroy']);
});
