<?php

use App\Enums\UserPermission;
use App\Http\Controllers\Admin\AccountExportController;
use App\Http\Controllers\Admin\ApprovedWithoutAccountController;
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\CallsController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DecisionController;
use App\Http\Controllers\Admin\DocumentReviewController;
use App\Http\Controllers\Admin\DocumentTypesController;
use App\Http\Controllers\Admin\DraftsController;
use App\Http\Controllers\Admin\InscriptionsController;
use App\Http\Controllers\Admin\InscriptionsExportController;
use App\Http\Controllers\Admin\InstitutionsController;
use App\Http\Controllers\Admin\NotEnrolledController;
use App\Http\Controllers\Admin\PaymentAccountController as AdminPaymentAccountController;
use App\Http\Controllers\Admin\PeopleController;
use App\Http\Controllers\Admin\RequirementsController;
use App\Http\Controllers\Admin\UsersController;
use App\Http\Controllers\ContactoController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InscriptionController;
use App\Http\Controllers\InscriptionStepController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\PaymentAccountController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SubmissionController;
use Illuminate\Support\Facades\Route;

/* Home pública (con sesión redirige a "Mi panel") */
Route::get('/', [HomeController::class, 'index'])->name('home');

/* ----------------------  ROUTES PARA ESTUDIANTES --------------------- */

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/panel', [PanelController::class, 'index'])->name('panel');

    Route::post('/inscripciones/{scholarship:code}', [InscriptionController::class, 'store'])->name('inscripciones.store');
    Route::delete('/inscripciones/{scholarship:code}', [InscriptionController::class, 'destroy'])->name('inscripciones.destroy');

    /* Corregir el propio DNI (solo antes de enviar una inscripción). Con límite: el rechazo por "ya existe" no tiene que servir para probar DNI. */
    Route::patch('/profile/dni', [ProfileController::class, 'updateDni'])->middleware('throttle:6,60')->name('profile.dni.update');

    /* Cuenta de cobro: se carga cuando una beca fue aprobada (los datos viajan por la API) */
    Route::get('/cuenta', [PaymentAccountController::class, 'show'])->name('cuenta');

    /* Descarga de un documento propio (disco privado) */
    Route::get('/documentos/{document}', [DocumentController::class, 'show'])->name('documentos.mostrar');

    /* Pantallas del formulario por pasos (los datos viajan por la API, ver routes/api.php) */
    // Elige el formulario de una beca (Estudio o Transporte) y va a su primer paso.
    Route::get('/inscripcion/beca/{beca}', [InscriptionController::class, 'continuar'])->whereIn('beca', ['study', 'transport'])->name('inscripcion.comenzar');
    Route::get('/inscripcion/identidad', [InscriptionStepController::class, 'identity'])->name('inscripcion.identidad');
    Route::get('/inscripcion/estudios', [InscriptionStepController::class, 'studies'])->name('inscripcion.estudios');
    Route::get('/inscripcion/madre', [InscriptionStepController::class, 'mother'])->name('inscripcion.madre');
    Route::get('/inscripcion/padre', [InscriptionStepController::class, 'father'])->name('inscripcion.padre');
    Route::get('/inscripcion/progenitor', [InscriptionStepController::class, 'parent'])->name('inscripcion.progenitor');
    Route::get('/inscripcion/extra', [InscriptionStepController::class, 'extra'])->name('inscripcion.extra');
    Route::get('/inscripcion/revisar', [InscriptionStepController::class, 'review'])->name('inscripcion.revisar');
    Route::post('/inscripcion/enviar', SubmissionController::class)->name('inscripcion.enviar');
});

/* ----------------------  PANEL DE ADMINISTRACIÓN --------------------- */
/* Cada pantalla se protege con un permiso (App\Enums\UserPermission), no con un rol. */

Route::middleware(['auth', 'verified', 'permission:'.UserPermission::AccederAlPanel->value])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        /* Ayuda: el manual para quienes administran. La ve todo el que entra al panel; cada sección, solo con su permiso (@can en la vista). */
        Route::view('/ayuda', 'admin.ayuda')->name('ayuda');

        Route::middleware('permission:'.UserPermission::VerInscripciones->value)->group(function () {
            Route::get('/inscripciones/estudio', [InscriptionsController::class, 'study'])->name('inscripciones.estudio');
            Route::get('/inscripciones/transporte', [InscriptionsController::class, 'transport'])->name('inscripciones.transporte');
            Route::get('/inscripciones/{inscription}', [InscriptionsController::class, 'show'])->whereNumber('inscription')->name('inscripciones.ver');
            Route::get('/exportar-inscripciones', [InscriptionsExportController::class, 'index'])->name('exportar-inscripciones');
            Route::get('/exportar-inscripciones/descargar', [InscriptionsExportController::class, 'download'])->name('exportar-inscripciones.descargar');
            Route::get('/no-inscriptos', [NotEnrolledController::class, 'index'])->name('no-inscriptos');
            Route::get('/aprobadas-sin-cuenta', [ApprovedWithoutAccountController::class, 'index'])->name('aprobadas-sin-cuenta');
            Route::get('/aprobadas-sin-cuenta/exportar', [ApprovedWithoutAccountController::class, 'export'])->name('aprobadas-sin-cuenta.exportar');
        });

        /* Borradores: solo con permisos propios (hoy, el superadmin). */
        Route::get('/borradores', [DraftsController::class, 'index'])
            ->middleware('permission:'.UserPermission::VerBorradores->value)
            ->name('borradores.index');
        Route::post('/borradores/{scholarship}/habilitar', [DraftsController::class, 'enable'])
            ->middleware('permission:'.UserPermission::HabilitarBorradores->value)
            ->whereNumber('scholarship')
            ->name('borradores.habilitar');

        /* Auditoría: quién hizo cada cambio importante (hoy, el superadmin; se le puede dar a un administrador). */
        Route::get('/auditoria', [AuditController::class, 'index'])
            ->middleware('permission:'.UserPermission::VerAuditoria->value)
            ->name('auditoria.index');
        Route::get('/auditoria/inscripciones', [AuditController::class, 'inscripciones'])
            ->middleware('permission:'.UserPermission::VerAuditoria->value)
            ->name('auditoria.inscripciones');

        /* Instituciones del formulario de Estudios (las trae todo administrador). */
        Route::middleware('permission:'.UserPermission::GestionarInstituciones->value)
            ->prefix('/instituciones')
            ->group(function () {
                Route::get('/', [InstitutionsController::class, 'index'])->name('instituciones.index');
                Route::get('/nueva', [InstitutionsController::class, 'create'])->name('instituciones.nueva');
                Route::post('/', [InstitutionsController::class, 'store'])->name('instituciones.guardar');
                Route::get('/{institution}/editar', [InstitutionsController::class, 'edit'])->whereNumber('institution')->name('instituciones.editar');
                Route::put('/{institution}', [InstitutionsController::class, 'update'])->whereNumber('institution')->name('instituciones.actualizar');
                Route::post('/{institution}/estado', [InstitutionsController::class, 'toggle'])->whereNumber('institution')->name('instituciones.estado');
                Route::get('/{institution}/unificar', [InstitutionsController::class, 'mergeForm'])->whereNumber('institution')->name('instituciones.unificar');
                Route::post('/{institution}/unificar', [InstitutionsController::class, 'merge'])->whereNumber('institution')->name('instituciones.unificar.guardar');
                Route::delete('/{institution}', [InstitutionsController::class, 'destroy'])->whereNumber('institution')->name('instituciones.eliminar');
            });

        /* Requisitos de documentos y tipos de documento: quien tenga el permiso (lo da el superadmin, por usuario). */
        Route::middleware('permission:'.UserPermission::GestionarRequisitos->value)
            ->prefix('/requisitos')
            ->group(function () {
                Route::get('/', [RequirementsController::class, 'index'])->name('requisitos.index');
                Route::get('/nuevo', [RequirementsController::class, 'create'])->name('requisitos.nuevo');
                Route::post('/', [RequirementsController::class, 'store'])->name('requisitos.guardar');

                Route::get('/tipos', [DocumentTypesController::class, 'index'])->name('requisitos.tipos.index');
                Route::get('/tipos/nuevo', [DocumentTypesController::class, 'create'])->name('requisitos.tipos.nuevo');
                Route::post('/tipos', [DocumentTypesController::class, 'store'])->name('requisitos.tipos.guardar');
                Route::get('/tipos/{documentType}/editar', [DocumentTypesController::class, 'edit'])->whereNumber('documentType')->name('requisitos.tipos.editar');
                Route::put('/tipos/{documentType}', [DocumentTypesController::class, 'update'])->whereNumber('documentType')->name('requisitos.tipos.actualizar');
                Route::delete('/tipos/{documentType}', [DocumentTypesController::class, 'destroy'])->whereNumber('documentType')->name('requisitos.tipos.eliminar');

                Route::get('/{requirement}/editar', [RequirementsController::class, 'edit'])->whereNumber('requirement')->name('requisitos.editar');
                Route::put('/{requirement}', [RequirementsController::class, 'update'])->whereNumber('requirement')->name('requisitos.actualizar');
                Route::delete('/{requirement}', [RequirementsController::class, 'destroy'])->whereNumber('requirement')->name('requisitos.eliminar');
            });

        /* Fechas de las convocatorias: quien tenga el permiso (lo da el superadmin, por usuario). */
        Route::middleware('permission:'.UserPermission::GestionarConvocatorias->value)
            ->prefix('/convocatorias')
            ->group(function () {
                Route::get('/', [CallsController::class, 'index'])->name('convocatorias.index');
                Route::get('/nueva', [CallsController::class, 'create'])->name('convocatorias.nueva');
                Route::post('/', [CallsController::class, 'store'])->name('convocatorias.guardar');
                Route::get('/{call}/editar', [CallsController::class, 'edit'])->whereNumber('call')->name('convocatorias.editar');
                Route::put('/{call}', [CallsController::class, 'update'])->whereNumber('call')->name('convocatorias.actualizar');
            });

        /* Usuarios: registrar administradores, cambiar el rol y habilitar o deshabilitar cuentas (hoy, el superadmin). */
        Route::middleware('permission:'.UserPermission::GestionarUsuarios->value)
            ->prefix('/usuarios')
            ->group(function () {
                Route::get('/', [UsersController::class, 'index'])->name('usuarios.index');
                Route::get('/nuevo', [UsersController::class, 'create'])->name('usuarios.nuevo');
                Route::post('/', [UsersController::class, 'store'])->name('usuarios.guardar');
                Route::patch('/{user}/rol', [UsersController::class, 'updateRole'])->whereNumber('user')->name('usuarios.rol');
                Route::get('/{user}/permisos', [UsersController::class, 'editPermissions'])->whereNumber('user')->name('usuarios.permisos');
                Route::put('/{user}/permisos', [UsersController::class, 'updatePermissions'])->whereNumber('user')->name('usuarios.permisos.guardar');
                Route::post('/{user}/reenviar-enlace', [UsersController::class, 'resendLink'])->whereNumber('user')->name('usuarios.reenviar-enlace');
                Route::post('/{user}/deshabilitar', [UsersController::class, 'disable'])->whereNumber('user')->name('usuarios.deshabilitar');
                Route::post('/{user}/habilitar', [UsersController::class, 'enable'])->whereNumber('user')->name('usuarios.habilitar');
            });

        /* Personas: buscar a cualquiera (también familiares sin cuenta) y corregir su nombre y fecha de nacimiento (se da por usuario). */
        Route::middleware('permission:'.UserPermission::GestionarPersonas->value)
            ->prefix('/personas')
            ->group(function () {
                Route::get('/', [PeopleController::class, 'index'])->name('personas.index');
                Route::get('/{person}', [PeopleController::class, 'show'])->whereNumber('person')->withTrashed()->name('personas.ver');
                Route::put('/{person}', [PeopleController::class, 'update'])->whereNumber('person')->withTrashed()->name('personas.actualizar');
                Route::put('/{person}/dni', [PeopleController::class, 'updateDni'])->whereNumber('person')->withTrashed()->name('personas.dni');
            });

        Route::middleware('permission:'.UserPermission::DecidirBecas->value)
            ->post('/inscripciones/{inscription}/becas/{scholarship}/decision', [DecisionController::class, 'store'])
            ->whereNumber(['inscription', 'scholarship'])
            ->name('becas.decidir');

        /* Exportación de las cuentas de cobro para el sistema de subsidios (hoy, el superadmin). */
        Route::middleware('permission:'.UserPermission::ExportarCuentas->value)
            ->prefix('/exportar-cuentas')
            ->group(function () {
                Route::get('/', [AccountExportController::class, 'index'])->name('exportar-cuentas');
                Route::get('/descargar', [AccountExportController::class, 'download'])->name('exportar-cuentas.descargar');
            });

        /* Cuenta de cobro: cargarla en nombre del alumno (hoy, el superadmin). */
        Route::middleware('permission:'.UserPermission::CargarCuentas->value)
            ->prefix('/inscripciones/{inscription}/cuenta')
            ->whereNumber('inscription')
            ->group(function () {
                Route::get('/cargar', [AdminPaymentAccountController::class, 'create'])->name('cuentas.cargar');
                Route::post('/cargar', [AdminPaymentAccountController::class, 'store'])->name('cuentas.guardar');
            });

        /* Cuenta de cobro: ver el CBU completo y la imagen, y verificarla o rechazarla (hoy, el superadmin). */
        Route::middleware('permission:'.UserPermission::VerCuentas->value)
            ->prefix('/inscripciones/{inscription}/cuenta')
            ->whereNumber('inscription')
            ->group(function () {
                Route::get('/', [AdminPaymentAccountController::class, 'show'])->name('cuentas.ver');
                Route::post('/{account}/verificar', [AdminPaymentAccountController::class, 'verify'])->whereNumber('account')->name('cuentas.verificar');
                Route::post('/{account}/rechazar', [AdminPaymentAccountController::class, 'reject'])->whereNumber('account')->name('cuentas.rechazar');
            });

        Route::middleware('permission:'.UserPermission::RevisarDocumentos->value)
            ->prefix('/inscripciones/{inscription}/documentos/{document}')
            ->whereNumber(['inscription', 'document'])
            ->group(function () {
                Route::post('/aprobar', [DocumentReviewController::class, 'approve'])->name('documentos.aprobar');
                Route::post('/rechazar', [DocumentReviewController::class, 'reject'])->name('documentos.rechazar');
            });
    });

/* Mail desde la sección de contacto (pública: va a estar en la home sin sesión) */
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
