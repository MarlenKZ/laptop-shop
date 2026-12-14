<?php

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
