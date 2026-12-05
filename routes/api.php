<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\RequestController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('auth/token', [AuthController::class, 'store'])
        ->middleware('throttle:api-login')
        ->name('auth.token.store');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('requests', [RequestController::class, 'index'])->name('requests.index');
        Route::post('requests', [RequestController::class, 'store'])->name('requests.store');
        Route::get('requests/{id}', [RequestController::class, 'show'])->whereNumber('id')->name('requests.show');
        Route::patch('requests/{id}', [RequestController::class, 'update'])->whereNumber('id')->name('requests.update');
    });
});
