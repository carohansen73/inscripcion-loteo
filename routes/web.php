<?php

use App\Enums\UserPermission;
use App\Http\Controllers\Admin\InicioController as AdminInicioController;
use App\Http\Controllers\ContactoController;
use App\Http\Controllers\DocumentoDescargaController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\InscripcionPasoController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/* Página pública (con sesión redirige a "Mi inscripción") */
Route::get('/', InicioController::class)->name('home');

/* ----------------------  CIUDADANO  --------------------- */

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/panel', PanelController::class)->name('panel');
    Route::get('/inscripcion/{paso}', InscripcionPasoController::class)->name('inscripcion.paso');
    Route::get('/documentos/{documento}', DocumentoDescargaController::class)->whereNumber('documento')->name('documentos.ver');
});

/* ----------------------  PANEL DE ADMINISTRACIÓN --------------------- */
/* Cada pantalla se protege con un permiso (App\Enums\UserPermission), no con un rol. */

Route::middleware(['auth', 'verified', 'permission:'.UserPermission::AccederAlPanel->value])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', AdminInicioController::class)->name('inicio');
    });

/* Consulta desde la sección de contacto de la home (pública) */
Route::post('/contacto', [ContactoController::class, 'enviar'])
    ->middleware('throttle:contact')
    ->name('contacto.enviar');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__.'/auth.php';

/*
 * Solo en tu máquina (APP_ENV=local): /errores/404, /errores/429, /errores/500... para ver y retocar las pantallas de
 * error de resources/views/errors/ sin tener que provocar el error. En el servidor esta ruta no existe.
 */
if (app()->environment('local')) {
    Route::get('/errores/{codigo}', fn (int $codigo) => abort($codigo, headers: $codigo === 429 ? ['Retry-After' => 3000] : []))
        ->whereNumber('codigo');
}
