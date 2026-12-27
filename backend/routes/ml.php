<?php

use App\Http\Controllers\MlController as M;
use Illuminate\Support\Facades\Route;

Route::get('lands/{id}/similar', [M::class, 'similar']);
Route::get('price-prediction', [M::class, 'price'])->middleware('throttle:20,1');
Route::get('recommendations', [M::class, 'forMe'])->middleware('auth:sanctum');
