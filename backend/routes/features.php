<?php
use App\Http\Controllers\Api\FeatureController as F;
use Illuminate\Support\Facades\Route;

Route::get('price-estimate', [F::class, 'estimate'])->middleware('throttle:30,1');
Route::middleware('auth:sanctum')->group(function () {
    Route::get('saved-searches', [F::class, 'index']);
    Route::post('saved-searches', [F::class, 'store']);
    Route::delete('saved-searches/{id}', [F::class, 'destroy']);
    Route::post('alerts/{id}/read', [F::class, 'read']);
});
