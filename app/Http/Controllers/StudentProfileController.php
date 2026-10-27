<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStudentProfileRequest;
use App\Models\Inscription;
use App\Models\Profile;
use App\Services\StudentProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentProfileController extends Controller
{
    /**
     * Crea o actualiza el perfil del alumno logueado.
     *
     * La inscripción define qué campos se exigen (estudio pide domicilio, transporte no).
     * Los errores de validación (incluido CUIL repetido) salen como 422 por el handler de Laravel.
     */
    public function store(StoreStudentProfileRequest $request, Inscription $inscription, StudentProfileService $service): JsonResponse
    {
        $profile = $service->createOrUpdate($request);

        // URLs de las imágenes: vienen de los accessors/appends del modelo
        return response()->json([
            'message' => 'Perfil guardado correctamente',
            'data' => $profile,
        ], $profile->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * Devuelve el perfil del alumno logueado (data = null si todavía no lo completó).
     */
    public function myProfile(Request $request): JsonResponse
    {
        return response()->json([
            'data' => Profile::where('user_id', $request->user()->id)->first(),
            'message' => 'OK',
        ]);
    }
}
