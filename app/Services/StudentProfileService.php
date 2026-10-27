<?php

namespace App\Services;

use App\Http\Requests\StoreStudentProfileRequest;
use App\Models\Profile;
use App\Models\StudentProfile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Exception;

class StudentProfileService {


    public function createOrUpdate(StoreStudentProfileRequest $request): Profile{

        // Validación de datos en request
        $validated = $request->validated();
        $userId = auth()->id();

        // Buscar si ya está inscripto
        $profile = Profile::where('user_id', $userId)->first();

        // Si ya existe hacer update filtrando nulls
        if($profile) {
            $profile->update($this->filterNulls($validated));
        } else{
            // Perfil nuevo: Create. 1- verifico que no exista ese cuil
            if (StudentProfile::where('cuil', $validated['cuil'])->exists()) {
                throw new \Exception('Ya existe un perfil con ese CUIL');
            }

            $profile = Profile::create([
                    ...$validated,
                    'user_id' => $userId,
                    'profile_type' => 'student',
                ]);
        }

            // Almaceno imgs
            if ($request->hasFile('front_document')) {
                $profile->front_document = $this->storeImage($request->file('front_document'));
            }
            if ($request->hasFile('back_document')) {
                $profile->back_document = $this->storeImage($request->file('back_document'));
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
