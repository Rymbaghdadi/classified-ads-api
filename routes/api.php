<?php

use App\Http\Controllers\Api\AdController;
use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::prefix('v1')->group(function () {
    Route::get('/ads/{ad}', [AdController::class, 'show']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/ads', [AdController::class, 'store']);
        Route::get('/my-ads', [AdController::class, 'myAds']);
    });
});