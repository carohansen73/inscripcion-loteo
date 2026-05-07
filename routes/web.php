<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\InscriptionAcademicController;
use App\Http\Controllers\InscriptionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RequiredFileController;
use App\Http\Controllers\StudentProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

/* ----------------------  ROUTES PARA ESTUDIANTES --------------------- */

/* HOME PARA USUARIOS - ESTUDIANTES */



/*   ---   RUTAS PANTALLAS   ---   */

Route::middleware('auth')->group(function () {
    // Inscripción
    Route::get('/inicio', [HomeController::class, 'index'])->name('home');

    /* Todos los pasos */
    Route::get('/inscripciones/{inscription}/paso/{step}', [InscriptionController::class, 'index'])
        ->name('inscripciones.wizard');

    Route::get('/contacto/enviar', [InscriptionController::class, 'index'])
        ->name('contacto.enviar');


    /*
    Route::get('/inscripciones/{inscription}/paso-1', [StudentProfileController::class, 'index'])
        ->name('inscripciones.paso1');

        // Paso 2
    Route::get('/inscripciones/{inscription}/paso-2', [InscriptionAcademicController::class, 'index'])
        ->name('inscripciones.paso2');
    */
});


/*   ---   RUTAS API   ---   */

// resource → incluye vistas (create, edit) / apiResource → solo endpoints API
// Si paso las rutas a api.php no usa csrf, para seguridad debo agregar + Sanctum -> ver a futuro o dejar asi!
Route::middleware('auth')->prefix('api')->group(function () {
    // Crear inscripción
    Route::post('/inscriptions', [InscriptionController::class, 'store']);

    // Paso 1 - Perfil del estudiante
    Route::get('/inscriptions/{inscription}/student-profile', [StudentProfileController::class, 'myProfile']);
    Route::post('/inscriptions/{inscription}/student-profile', [StudentProfileController::class, 'store']);


    // Paso 2 - Datos académicos
    Route::post('/inscriptions/{inscription}/academic', [InscriptionAcademicController::class, 'store']);
    Route::get('/inscriptions/{inscription}/academic', [InscriptionAcademicController::class, 'show']);

    //Get archivos requeridos por tipo de inscripción, paso y periodo
    Route::get('/inscriptions/{inscription}/required-files', [RequiredFileController::class, 'index']);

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
