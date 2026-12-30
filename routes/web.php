<?php

use App\Enums\UserPermission;
use App\Http\Controllers\Admin\InicioController as AdminInicioController;
use App\Http\Controllers\ContactoController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\InscripcionPasoController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\ConvocatoriaEstadoController;
use App\Http\Controllers\Admin\ConvocatoriaFechasController;
use App\Http\Controllers\Admin\InscripcionController as AdminInscripcionController;
use App\Http\Controllers\Admin\PersonaController;
use App\Http\Controllers\Admin\ListadoPublicacionController;
use App\Http\Controllers\Admin\CiudadanoController as AdminCiudadanoController;
use App\Http\Controllers\Admin\InscripcionController;
use App\Http\Controllers\Admin\InscripcionPresencialPasoController;

/* Página pública (con sesión redirige a "Mi inscripción") */
Route::get('/', InicioController::class)->name('home');

/* ----------------------  CIUDADANO  --------------------- */

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/panel', PanelController::class)->name('panel');
    Route::get('/inscripcion/{paso}', InscripcionPasoController::class)->name('inscripcion.paso');
});

/* ----------------------  PANEL DE ADMINISTRACIÓN --------------------- */
/* Cada pantalla se protege con un permiso (App\Enums\UserPermission), no con un rol. */

Route::middleware(['auth', 'verified', 'permission:'.UserPermission::AccederAlPanel->value])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/', AdminInicioController::class)->name('inicio');

        /* Convocatoria */
        Route::patch('/convocatoria/{convocatoria}/estado', ConvocatoriaEstadoController::class)
            ->middleware('permission:'.UserPermission::GestionarConvocatorias->value)
            ->name('convocatoria.estado');

        Route::patch('/convocatoria/{convocatoria}/fechas', ConvocatoriaFechasController::class)
            ->middleware('permission:'.UserPermission::GestionarConvocatorias->value)
            ->name('convocatoria.fechas');

        Route::patch('/convocatoria/{convocatoria}/publicacion', ListadoPublicacionController::class)
            ->middleware('permission:'.UserPermission::ExportarListados->value)
            ->name('convocatoria.publicacion');

        /* Ciudadanos */
        Route::get('/ciudadanos', [AdminCiudadanoController::class, 'index'])
            ->middleware('permission:'.UserPermission::VerInscripciones->value)
            ->name('ciudadanos.index');

        Route::get('/ciudadanos-exportar', [AdminCiudadanoController::class, 'exportar'])
            ->middleware('permission:'.UserPermission::ExportarListados->value)
            ->name('ciudadanos.exportar');

        Route::get('/ciudadanos/{ciudadano}', [AdminCiudadanoController::class, 'show'])
            ->middleware('permission:'.UserPermission::VerInscripciones->value)
            ->name('ciudadanos.show');

        Route::delete('/ciudadanos/{ciudadano}', [AdminCiudadanoController::class, 'destroy'])
            ->middleware('permission:'.UserPermission::RevisarInscripciones->value)
            ->name('ciudadanos.destroy');

        /* Personas: el ciudadano por sus datos, tenga o no cuenta web */
        Route::get('/personas/{persona}', [PersonaController::class, 'show'])
            ->middleware('permission:'.UserPermission::VerInscripciones->value)
            ->name('personas.show');

        Route::delete('/personas/{persona}', [PersonaController::class, 'destroy'])
            ->middleware('permission:'.UserPermission::RevisarInscripciones->value)
            ->name('personas.destroy');

        Route::middleware('permission:'.UserPermission::CargarPresenciales->value)->group(function () {
            Route::get('/personas/{persona}/editar', [PersonaController::class, 'edit'])->name('personas.edit');
            Route::patch('/personas/{persona}', [PersonaController::class, 'update'])->name('personas.update');
            Route::post('/personas/{persona}/cuenta', [PersonaController::class, 'crearCuenta'])->name('personas.cuenta');
        });

        /* La carga en una sola pantalla se reemplazó por el formulario por pasos: la dirección vieja lleva ahí. */
        Route::redirect('/inscripciones/presencial/crear', '/admin/inscripciones/presencial/pasos/crear')
            ->name('inscripciones.presencial.create');

        /* Inscripciones — formulario por pasos: carga presencial y edición de cualquier inscripción */

           Route::prefix('inscripciones/presencial/pasos')
    ->name('inscripciones.presencial.')
    ->middleware('permission:'.UserPermission::CargarPresenciales->value)
    ->group(function () {
        Route::get('/crear', [InscripcionPresencialPasoController::class, 'crear'])->name('pasos.crear');
        Route::get('/{inscripcion}/paso/{paso}', [InscripcionPresencialPasoController::class, 'show'])->name('paso');
        Route::post('/{inscripcion}/paso/{paso}', [InscripcionPresencialPasoController::class, 'update'])->name('paso.guardar');
    });

        /* Inscripciones — listado, exportación y detalle */
        Route::get('/inscripciones', [AdminInscripcionController::class, 'index'])
            ->middleware('permission:'.UserPermission::VerInscripciones->value)
            ->name('inscripciones.index');

        Route::get('/inscripciones-exportar', [AdminInscripcionController::class, 'exportar'])
            ->middleware('permission:'.UserPermission::ExportarListados->value)
            ->name('inscripciones.exportar');

        Route::get('/inscripciones/{inscripcion}', [AdminInscripcionController::class, 'show'])
            ->middleware('permission:'.UserPermission::VerInscripciones->value)
            ->name('inscripciones.show');

        Route::patch('/inscripciones/{inscripcion}', [AdminInscripcionController::class, 'update'])
            ->middleware('permission:'.UserPermission::RevisarInscripciones->value)
            ->name('inscripciones.update');

        Route::delete('/inscripciones/{inscripcion}', [AdminInscripcionController::class, 'destroy'])
            ->middleware('permission:'.UserPermission::RevisarInscripciones->value)
            ->name('inscripciones.destroy');

        Route::post('/inscripciones/{inscripcion}/asignar-numero', [AdminInscripcionController::class, 'asignarNumero'])
            ->middleware('permission:'.UserPermission::RevisarInscripciones->value)
            ->name('inscripciones.asignar-numero');

        Route::post('/inscripciones/{inscripcion}/liberar-numero', [AdminInscripcionController::class, 'liberarNumero'])
            ->middleware('permission:'.UserPermission::RevisarInscripciones->value)
            ->name('inscripciones.liberar-numero');

        Route::get('/inscripciones/{inscripcion}/pdf', [AdminInscripcionController::class, 'pdf'])
            ->middleware('permission:'.UserPermission::ExportarListados->value)
            ->name('inscripciones.pdf');

        Route::get('/inscripciones/{inscripcion}/documentos/{documento}', [AdminInscripcionController::class, 'descargarDocumento'])
            ->middleware('permission:'.UserPermission::VerInscripciones->value)
            ->name('inscripciones.documentos.descargar');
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

    require __DIR__.'/mails.php'; // /mails: cómo se ven los mails
}
