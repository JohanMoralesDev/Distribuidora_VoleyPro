<?php

use App\Http\Controllers\Api\ApiAuthController;
use App\Http\Controllers\Api\ColombiaLocationController;
use App\Http\Controllers\Api\ProductApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [ApiAuthController::class, 'login'])->middleware('throttle:10,1');

    // Consulta pública para los selectores de ubicación del formulario de clientes.
    Route::get('/locations/departments', [ColombiaLocationController::class, 'departments'])->middleware('throttle:60,1');
    Route::get('/locations/departments/{department}/cities', [ColombiaLocationController::class, 'cities'])
        ->whereNumber('department')
        ->middleware('throttle:60,1');

    Route::middleware(['auth:sanctum', 'role:administrador,empleado'])->group(function () {
        Route::get('/auth/me', [ApiAuthController::class, 'me']);
        Route::post('/auth/logout', [ApiAuthController::class, 'logout']);
        Route::apiResource('products', ProductApiController::class);
    });
});
