<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API (JSON) para nuestras propias pantallas
|--------------------------------------------------------------------------
|
| Se llama desde el navegador con la sesión del alumno (Sanctum en modo SPA), por eso no hay
| tokens. Todas las rutas exigen sesión (auth:sanctum), email verificado y usuario habilitado.
| Laravel agrega el prefijo /api. Los errores de validación salen como 422 con JSON.
|
*/

Route::middleware(['auth:sanctum', 'verified', 'enabled'])->group(function () {
    Route::get('/user', fn (Request $request) => [
        'name' => $request->user()->display_name,
        'email' => $request->user()->email,
    ])->name('api.user');
});
