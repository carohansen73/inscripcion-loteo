<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudentProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

/* ----------------------  ROUTES PARA ESTUDIANTES --------------------- */

/* HOME PARA USUARIOS - ESTUDIANTES */
Route::get('/home', function () {
    return view('student.home');
})->middleware('auth')->name('home');


/*  RUTAS PARA INSCRIPCION A BECAS  */
// resource → incluye vistas (create, edit)
// apiResource → solo endpoints API
// Si paso las rutas a api.php no usa csrf, para seguridad debo agregar + Sanctum -> ver a futuro o dejar asi!
Route::middleware('auth')->group(function () {
    Route::get('/mi-perfil-estudiante', [StudentProfileController::class, 'myProfile']); // Usuario logueado
    Route::post('/perfil-estudiante', [StudentProfileController::class, 'store']);
    Route::put('/perfil-estudiante/{studentProfile}', [StudentProfileController::class, 'update']);
});


Route::middleware(['auth'])->group(function () {
    Route::get('/inscripcion/estudio', [StudentProfileController::class, 'index'])
        ->name('student.profile.index');
});

/* ------------------------  ROUTES PARA ADMIN ----------------------- */


/* DASHBOARD PARA EL ADMIN */
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});


require __DIR__.'/auth.php';
