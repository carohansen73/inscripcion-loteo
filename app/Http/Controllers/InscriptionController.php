<?php

namespace App\Http\Controllers;

use App\Enums\ScholarshipStatus;
use App\Models\Inscription;
use App\Http\Requests\StoreInscriptionRequest;
use App\Http\Requests\UpdateInscriptionRequest;
use App\Services\InscriptionService;
use Illuminate\Validation\Rule;

class InscriptionController extends Controller
{
    protected $inscriptionService;

    public function __construct(InscriptionService $inscriptionService)
    {
        $this->inscriptionService = $inscriptionService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreInscriptionRequest $request)
    {
        try {

            $profile = $this->inscriptionService->create($request);

            // Respuesta con (URLs obtengo del model appends y accessors)
            return response()->json([
                'message' => 'Perfil creado',
                'data' => $profile
            ], 201);


            $request->validate([
                'status' => ['required', Rule::in(ScholarshipStatus::all())],
            ]);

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

        //   en service
        // $scholarship->status = ScholarshipStatus::EN_PROCESO;
    }

    /**
     * Display the specified resource.
     */
    public function show(Inscription $inscription)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Inscription $inscription)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateInscriptionRequest $request, Inscription $inscription)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Inscription $inscription)
    {
        //
    }
}
