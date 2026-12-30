<?php

use App\Http\Controllers\Api\DatosController;
use App\Http\Controllers\Api\DocumentoController;
use App\Http\Controllers\Api\EnvioController;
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

    Route::get('/inscripcion/revision', [EnvioController::class, 'show']);
    Route::post('/inscripcion/enviar', [EnvioController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/inscripcion/documentos', [DocumentoController::class, 'index']);
    Route::middleware('throttle:documentos')->group(function () {
        Route::post('/inscripcion/documentos', [DocumentoController::class, 'store']);
        Route::delete('/inscripcion/documentos/{documento}', [DocumentoController::class, 'destroy'])->whereNumber('documento');
    });
});
