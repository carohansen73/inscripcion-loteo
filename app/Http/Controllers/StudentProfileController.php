<?php

namespace App\Http\Controllers;

use App\Models\StudentProfile;
use App\Http\Requests\StoreStudentProfileRequest;
use App\Http\Requests\UpdateStudentProfileRequest;
use App\Models\Inscription;
use App\Services\StudentProfileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class StudentProfileController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Inscription $inscription)
    {
        return view('student.profile.index', compact('inscription'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
         return view('ui.guardavidas.create', compact(
            'playas', 'puestos', 'guardavida'
        ));
    }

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
                'message' => 'Perfil creado',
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
     * para q el admin vea un perfil.
     */
    public function show(StudentProfile $studentProfile)
    {
        return response()->json($studentProfile);
    }

     /**
     * perfil de estudiante del usuario logueado.
     */
    public function myProfile(Request $request)
    {
        // try {
          Log::info('Entró a myProfile');
\Log::info('REQUEST', $request->all());
\Log::info('USER', ['id' => $request->user()->id]);

            $profile = StudentProfile::where('user_id', $request->user()->id)->first();
            \Log::info('Perfil encontrado', [
    'profile' => $profile
]);

            return response()->json($profile);

        // } catch (\Exception $e) {

        //  dd($request->all());

        //     Log::error($e); // (para debug)

        //     return response()->json([
        //         'error' => 'Perfil no disponible aún'
        //     ], 200); //  no tirar 500 para que no sea un error critico

        // }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(StudentProfile $studentProfile)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateStudentProfileRequest $request, StudentProfile $studentProfile, StudentProfileService $service)
    {
        $profile = $service->update($studentProfile, $request->validated());

        return response()->json([
            'message' => 'Perfil actualizado',
            'data' => $profile
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(StudentProfile $studentProfile)
    {
        //
    }





}
