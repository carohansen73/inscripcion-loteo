<?php

use App\Http\Controllers\ContactoController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

/* ----------------------  ROUTES PARA ESTUDIANTES --------------------- */

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/inicio', [HomeController::class, 'index'])->name('home');
});

/* Mail desde la sección de contacto (pública: va a estar en la home sin sesión) */
Route::post('/contacto', [ContactoController::class, 'enviar'])
    ->middleware('throttle:contact')
    ->name('contacto.enviar');

/* ------------------------  ROUTES PARA ADMIN ----------------------- */

/* DASHBOARD PARA EL ADMIN */
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__.'/auth.php';
