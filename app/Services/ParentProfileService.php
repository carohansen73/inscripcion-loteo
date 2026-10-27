<?php

namespace App\Services;

use App\Models\Profile;
use App\Models\ProfileRelationship;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Madre / padre del alumno (pasos 3 y 4 de la beca de estudio).
 *
 * Cada progenitor es un Profile (profile_type = 'parent') enlazado al perfil del alumno
 * mediante profile_relationships. Si está ausente no hay Profile: solo el motivo y el certificado.
 */
class ParentProfileService
{
    /** Valor que viaja desde el front => código guardado en profile_relationships.relationship */
    public const TYPES = ['mother', 'father'];

    private const RELATIONSHIP = [
        'mother' => ProfileRelationship::MOTHER,
        'father' => ProfileRelationship::FATHER,
    ];

    private const PROFILE_FIELDS = [
        'name', 'lastname', 'dni', 'cuil', 'birthday', 'phone', 'marital_state', 'occupation',
        'income', 'street', 'number', 'floor', 'apartment', 'city', 'postcode',
    ];

    /**
     * Datos del progenitor para rellenar el formulario, o null si todavía no se cargó.
     *
     * @return array<string, mixed>|null
     */
    public function find(User $user, string $type): ?array
    {
        $relation = $this->relationFor($user, $type);

        return $relation ? $this->payload($relation) : null;
    }

    public function hasAbsenceCertificate(User $user, ?string $type): bool
    {
        if (! in_array($type, self::TYPES, true)) {
            return false;
        }

        return (bool) $this->relationFor($user, $type)?->absence_certificate_url;
    }

    /**
     * Crea o actualiza al progenitor (o lo marca como ausente).
     *
     * @param  array<string, mixed>  $data  datos validados por StoreParentProfileRequest
     * @return array<string, mixed>
     */
    public function save(User $user, array $data, ?UploadedFile $certificate = null): array
    {
        $student = Profile::where('user_id', $user->id)->first();

        if (! $student) {
            throw ValidationException::withMessages([
                'profile' => 'Complete primero el paso 1 (su perfil).',
            ]);
        }

        $type = $data['parent_type'];

        return DB::transaction(function () use ($student, $user, $data, $type, $certificate) {
            $relation = ProfileRelationship::where('profile_id', $student->id)
                ->where('relationship', self::RELATIONSHIP[$type])
                ->first()
                ?? new ProfileRelationship([
                    'profile_id' => $student->id,
                    'relationship' => self::RELATIONSHIP[$type],
                ]);

            if ($data['is_absent'] ?? false) {
                $this->markAbsent($relation, $data['absence_reason'], $certificate, $user);
            } else {
                $this->markPresent($relation, Arr::only($data, self::PROFILE_FIELDS));
            }

            return $this->payload($relation->fresh(['relatedProfile']));
        });
    }

    private function markPresent(ProfileRelationship $relation, array $attributes): void
    {
        $parent = $relation->relatedProfile;

        // Un perfil que quedó huérfano (el progenitor fue marcado ausente y ahora se vuelve a cargar)
        // se reutiliza. Si el DNI pertenece a un perfil enlazado a otro alumno se rechaza (ver ESTADO.md).
        if (! $parent) {
            $existing = Profile::where('dni', $attributes['dni'])->first();

            if ($existing && ! ProfileRelationship::where('related_profile_id', $existing->id)->exists()) {
                $parent = $existing;
            }
        }

        // El DNI identifica al familiar: no puede pertenecer a otra persona ya cargada
        $dniInUse = Profile::where('dni', $attributes['dni'])
            ->when($parent, fn ($query) => $query->whereKeyNot($parent->id))
            ->exists();

        if ($dniInUse) {
            throw ValidationException::withMessages(['dni' => 'Ya existe una persona cargada con ese DNI.']);
        }

        $attributes = array_filter($attributes, fn ($value) => ! is_null($value));

        if ($parent) {
            $parent->update($attributes);
        } else {
            $parent = Profile::create($attributes + ['profile_type' => 'parent']);
        }

        // No se borra nada: el motivo y el certificado de una ausencia anterior se conservan guardados
        $relation->fill([
            'related_profile_id' => $parent->id,
            'is_absent' => false,
        ])->save();
    }

    private function markAbsent(ProfileRelationship $relation, string $reason, ?UploadedFile $certificate, User $user): void
    {
        if ($certificate) {
            // No se borra el certificado anterior: queda en el disco aunque deje de estar referenciado
            $path = $certificate->storeAs(
                "inscriptions/{$user->id}/parents",
                "{$relation->relationship}_absence_".now()->timestamp.'.'.$certificate->getClientOriginalExtension(),
                'public'
            );
        }

        // Solo se desenlaza: el perfil del progenitor no se borra
        $relation->fill([
            'related_profile_id' => null,
            'is_absent' => true,
            'absence_reason' => $reason,
            'absence_certificate_url' => $path ?? $relation->absence_certificate_url,
        ])->save();
    }

    private function relationFor(User $user, string $type): ?ProfileRelationship
    {
        $student = Profile::where('user_id', $user->id)->first();

        return $student
            ? ProfileRelationship::with('relatedProfile')
                ->where('profile_id', $student->id)
                ->where('relationship', self::RELATIONSHIP[$type])
                ->first()
            : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(ProfileRelationship $relation): array
    {
        $parent = $relation->relatedProfile;

        // El motivo y el certificado solo se informan mientras el progenitor figura ausente
        $showAbsence = $relation->is_absent && $relation->absence_certificate_url;

        return array_merge($parent ? $parent->toArray() : ['id' => null], [
            'is_absent' => $relation->is_absent,
            'absence_reason' => $relation->is_absent ? $relation->absence_reason : null,
            'absence_certificate_url' => $showAbsence
                ? Storage::disk('public')->url($relation->absence_certificate_url)
                : null,
        ]);
    }
}
