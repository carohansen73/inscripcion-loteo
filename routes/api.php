<?php

use App\Http\Controllers\Api\ChildrenController;
use App\Http\Controllers\Api\DocumentsController;
use App\Http\Controllers\Api\ExtraController;
use App\Http\Controllers\Api\FamilyMemberController;
use App\Http\Controllers\Api\IdentityController;
use App\Http\Controllers\Api\PaymentAccountController;
use App\Http\Controllers\Api\StudiesController;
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

    /*
    | Formulario de inscripción, un recurso por paso (singular: siempre es el del alumno logueado).
    | GET /api/inscription/identity  → datos para precargar
    | PUT /api/inscription/identity  → guarda el paso (422 con los errores por campo si no valida)
    */
    Route::prefix('inscription')->name('api.inscription.')->group(function () {
        Route::get('/identity', [IdentityController::class, 'show'])->name('identity.show');
        Route::put('/identity', [IdentityController::class, 'update'])->name('identity.update');

        // Estudios: carrera, año que cursa, institución (del listado u "Otra") y ciudad.
        Route::get('/studies', [StudiesController::class, 'show'])->name('studies.show');
        Route::put('/studies', [StudiesController::class, 'update'])->name('studies.update');

        // Extra (solo Estudio): vivienda, vehículo, ocupación e ingresos del alumno.
        Route::get('/extra', [ExtraController::class, 'show'])->name('extra.show');
        Route::put('/extra', [ExtraController::class, 'update'])->name('extra.update');
    });

    /*
    | Hijos del alumno (solo Estudio, sin tope).
    | GET /api/inscription/children  → lista de hijos cargados
    | PUT /api/inscription/children  → guarda la lista completa (agrega, mantiene y quita)
    */
    Route::get('/inscription/children', [ChildrenController::class, 'show'])->name('api.children.show');
    Route::put('/inscription/children', [ChildrenController::class, 'update'])->name('api.children.update');

    /*
    | Documentos: GET lista lo que se pide (opcional ?step=), POST sube uno, DELETE lo saca.
    */
    Route::get('/inscription/documents', [DocumentsController::class, 'index'])->name('api.documents.index');
    Route::post('/inscription/documents', [DocumentsController::class, 'store'])->name('api.documents.store');
    Route::delete('/inscription/documents/{document}', [DocumentsController::class, 'destroy'])->name('api.documents.destroy');

    /*
    | Madre y padre, o tutora y tutor (lo que va en la URL es el casillero: madre, padre o progenitor).
    | `progenitor` es el de Transporte: el alumno menor elige ahí si carga a su madre o a su padre.
    | GET /api/inscription/family/madre  → lo ya cargado (vacío si todavía no cargó nada)
    | PUT /api/inscription/family/madre  → lo guarda (o guarda la ausencia, si la beca la permite)
    */
    Route::get('/inscription/family/{slot}', [FamilyMemberController::class, 'show'])->name('api.family.show');
    Route::put('/inscription/family/{slot}', [FamilyMemberController::class, 'update'])->name('api.family.update');

    /*
    | Cuenta de cobro (una sola por inscripción, sirve para todas las becas; solo con una beca aprobada).
    | POST /api/payment-account  → la carga (multipart: holder, cbu, imagen y, si hace falta, los datos del titular)
    */
    Route::post('/payment-account', [PaymentAccountController::class, 'store'])->name('api.payment-account.store');
});
