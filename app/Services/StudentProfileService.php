<?php

namespace App\Services;

use App\Http\Requests\StoreStudentProfileRequest;
use App\Models\Profile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class StudentProfileService {


    public function createOrUpdate(StoreStudentProfileRequest $request): Profile{

        // Validación de datos en request (las imágenes se guardan aparte)
        $validated = Arr::except($request->validated(), ['front_document', 'back_document']);
        $userId = auth()->id();

        // Buscar si ya está inscripto
        $profile = Profile::where('user_id', $userId)->first();

        // El CUIL no puede repetirse entre alumnos (se ignora el propio perfil)
        $cuilInUse = Profile::where('cuil', $validated['cuil'])
            ->where('profile_type', 'student')
            ->when($profile, fn ($query) => $query->whereKeyNot($profile->id))
            ->exists();

        if ($cuilInUse) {
            throw ValidationException::withMessages(['cuil' => 'Ya existe un perfil con ese CUIL.']);
        }

        // Si ya existe hacer update filtrando nulls
        if($profile) {
            $profile->update($this->filterNulls($validated));
        } else{
            $profile = Profile::create([
                    ...$validated,
                    'user_id' => $userId,
                    'profile_type' => 'student',
                ]);
        }

        // Almaceno imgs (y borro la anterior para no dejar fotos del DNI huérfanas)
        foreach (['front_document', 'back_document'] as $field) {
            if ($request->hasFile($field)) {
                if ($profile->{$field}) {
                    Storage::disk('public')->delete($profile->{$field});
                }

                $profile->{$field} = $this->storeImage($request->file($field));
            }
        }

        //  Guardo cambios (paths de imágenes)
        $profile->save();

        return $profile;
    }

    /**
     * Filtrar nulls para no pisar campos existentes con null.
     * TODO: Si neceita borrar un campo se maneja con un endpoint separado
     * @param [array] $data
     * @return array $data
     */
    private function filterNulls(array $data): array {
        return array_filter($data, fn($value) => !is_null($value));
    }

    /**
     * Almacenar imagenes en public/documents
     *
     * @param [file] $file
     * @return string $path
     */
    function storeImage($file): string {
        $manager = new ImageManager(new Driver());

        $image = $manager->read($file)
        ->scale(width: 1200) // mantiene proporción
        ->toJpeg(75);

        $path = 'documents/' . uniqid() . '.jpg';

        Storage::disk('public')->put($path, (string) $image);

        return $path;
    }



}
