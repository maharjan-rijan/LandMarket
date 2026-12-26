<?php
use App\Http\Controllers\Api\ListingController;
use Illuminate\Support\Facades\Route;

Route::get('listings/search', [ListingController::class, 'search']);
Route::middleware('auth:sanctum')->group(function () {
    Route::post('listings', [ListingController::class, 'store']);
    Route::post('listings/{id}/documents', [ListingController::class, 'upload']);
    Route::get('listings/{id}/history', [ListingController::class, 'history']);
    Route::post('listings/{id}/transfer', [ListingController::class, 'transfer']);
    Route::get('admin/listings', [ListingController::class, 'queue']);
    Route::get('admin/documents/{id}', [ListingController::class, 'document']);
    Route::post('admin/listings/{id}/review', [ListingController::class, 'review']);
});
