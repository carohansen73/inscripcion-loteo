<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreParentProfileRequest;
use App\Models\Inscription;
use App\Services\ParentProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ParentProfileController extends Controller
{
    /**
     * Devuelve al progenitor pedido (?type=mother|father), o data = null si todavía no se cargó.
     */
    public function show(Request $request, Inscription $inscription, ParentProfileService $service): JsonResponse
    {
        abort_unless($inscription->user_id === $request->user()->id, 403);

        $type = $request->validate([
            'type' => ['required', Rule::in(ParentProfileService::TYPES)],
        ])['type'];

        return response()->json([
            'data' => $service->find($request->user(), $type),
            'message' => 'OK',
        ]);
    }

    /**
     * Crea o actualiza al progenitor (o lo marca como ausente).
     */
    public function store(StoreParentProfileRequest $request, Inscription $inscription, ParentProfileService $service): JsonResponse
    {
        $data = $service->save(
            $request->user(),
            array_merge($request->validated(), ['is_absent' => $request->boolean('is_absent')]),
            $request->file('absence_certificate'),
        );

        return response()->json([
            'message' => 'Datos guardados correctamente',
            'data' => $data,
        ]);
    }
}
