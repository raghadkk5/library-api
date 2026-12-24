<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('categories', [\App\Http\Controllers\CategoryController::class, 'index']);
Route::get('categories/{category}', [\App\Http\Controllers\CategoryController::class, 'show']);

Route::prefix('admin')->group(function () {
    Route::post('categories', [\App\Http\Controllers\CategoryController::class, 'store']);
    Route::match(['put','patch'], 'categories/{category}', [\App\Http\Controllers\CategoryController::class, 'update']);
    Route::delete('categories/{category}', [\App\Http\Controllers\CategoryController::class, 'destroy']);
});
