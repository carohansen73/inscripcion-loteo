<?php

use App\Http\Controllers\Api\DatosController;
use App\Http\Controllers\Api\FiadorController;
use App\Http\Controllers\Api\GrupoFamiliarController;
use App\Http\Controllers\Api\IngresosController;
use Illuminate\Support\Facades\Route;

/* API de los pasos de la inscripción. Todas estas rutas empiezan solas con /api. */
Route::middleware(['auth:sanctum', 'enabled', 'verified'])->group(function () {
    Route::get('/inscripcion/datos', [DatosController::class, 'show']);
    Route::put('/inscripcion/datos', [DatosController::class, 'update']);

    Route::get('/inscripcion/grupo-familiar', [GrupoFamiliarController::class, 'show']);
    Route::put('/inscripcion/grupo-familiar', [GrupoFamiliarController::class, 'update']);

    Route::get('/inscripcion/ingresos', [IngresosController::class, 'show']);
    Route::put('/inscripcion/ingresos', [IngresosController::class, 'update']);

    Route::get('/inscripcion/fiador', [FiadorController::class, 'show']);
    Route::put('/inscripcion/fiador', [FiadorController::class, 'update']);
});
