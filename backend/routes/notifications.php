<?php
use App\Http\Controllers\Api\NotificationController as N;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('notifications')->group(function () {
    Route::get('/', [N::class, 'index']);
    Route::post('read-all', [N::class, 'readAll']);
    Route::post('{id}/read', [N::class, 'read']);
});
