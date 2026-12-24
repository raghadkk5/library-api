<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;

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

Route::get('books', [\App\Http\Controllers\BookController::class, 'index']);
Route::get('books/{book}', [\App\Http\Controllers\BookController::class, 'show']);

Route::prefix('admin')->group(function () {
    Route::post('books', [\App\Http\Controllers\BookController::class, 'store']);
    Route::match(['put','patch'], 'books/{book}', [\App\Http\Controllers\BookController::class, 'update']);
    Route::delete('books/{book}', [\App\Http\Controllers\BookController::class, 'destroy']);
});
