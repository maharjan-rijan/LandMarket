<?php
use App\Http\Controllers\Api\DocumentAccessController as D;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('documents/{id}', [D::class, 'file']); // access checked in the controller

    Route::middleware('role:seller')->prefix('seller')->group(function () {
        Route::get('lands/{id}/document-manager', [D::class, 'manage']);
        Route::post('lands/{id}/document-manager', [D::class, 'replace']);
        Route::patch('document-requests/{id}', [D::class, 'respond']);
    });

    Route::middleware('role:buyer')->group(function () {
        Route::get('lands/{id}/document-access', [D::class, 'access']);
        Route::post('lands/{id}/document-access', [D::class, 'requestAccess']);
    });
});
