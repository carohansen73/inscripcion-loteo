<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inscription\IdentityRequest;
use App\Http\Resources\IdentityResource;
use App\Models\Inscription;
use App\Services\IdentityStepService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * API del paso "Identidad": GET devuelve los datos para precargar, PUT los guarda.
 * Siempre trabaja sobre la persona del alumno logueado (no recibe ids por la URL).
 */
class IdentityController extends Controller
{
    public function show(Request $request): IdentityResource
    {
        Gate::authorize('fill', Inscription::class);

        return new IdentityResource($request->user()->person);
    }

    public function update(IdentityRequest $request, IdentityStepService $service): IdentityResource
    {
        return new IdentityResource($service->save($request->user()->person, $request->validated()));
    }
}
