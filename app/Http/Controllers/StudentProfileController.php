<?php

namespace App\Http\Controllers;

use App\Models\StudentProfile;
use App\Http\Requests\StoreStudentProfileRequest;
use App\Http\Requests\UpdateStudentProfileRequest;
use App\Models\Inscription;
use App\Models\Profile;
use App\Services\StudentProfileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class StudentProfileController extends Controller
{

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreStudentProfileRequest $request, StudentProfileService $service)
    {
        try {
            // Muevo la lógica al Service
            $profile = $service->createOrUpdate($request);

            // Respuesta con (URLs obtengo del model appends y accessors)
            return response()->json([
                'message' => 'Perfil creado correctamente',
                'data' => $profile
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Error de validación',
                'errors' => $e->errors()
            ], 422);
        }  catch (\Exception $e) {

            return response()->json([
                'message' => 'Error del servidor: ' . $e->getMessage()
            ], 500);
        }
    }

     /**
     * Devuelve el perfil del estudiante logueado.
     */
    public function myProfile(Request $request)
    {
        // try {
        // Log::info('Entró a myProfile');
        // \Log::info('REQUEST', $request->all());
        // \Log::info('USER', ['id' => $request->user()->id]);

        $profile = Profile::where('user_id', $request->user()->id)->first();
        // \Log::info('Perfil encontrado', [
        //     'profile' => $profile
        // ]);

        return response()->json([
            'data' => $profile,
            'message' => 'OK'
        ]);

        // } catch (\Exception $e) {

        //  dd($request->all());

        //     Log::error($e); // (para debug)

        //     return response()->json([
        //         'error' => 'Perfil no disponible aún'
        //     ], 200); //  no tirar 500 para que no sea un error critico

        // }
    }

    /**
     * Devuelve cualquier perfil por ID (para q el admin vea un perfil).
     */
    public function show(Profile $profile)
    {
        return response()->json(['data' => $profile]);
    }

}
