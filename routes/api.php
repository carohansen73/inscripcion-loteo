<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\DatosController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware(['auth:sanctum', 'enabled', 'verified'])->group(function () {
    Route::get('/inscripcion/datos', [DatosController::class, 'show']);
    Route::put('/inscripcion/datos', [DatosController::class, 'update']);
});
