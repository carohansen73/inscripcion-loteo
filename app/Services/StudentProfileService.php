<?php

namespace App\Services;

use App\Models\StudentProfile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Exception;

class StudentProfileService {


    public function createOrUpdate($request){

        // Validación de datos en request
        $validated = $request->validated();
        $userId = auth()->id();

        $profile = StudentProfile::where('user_id', $userId)->first();

        // Si ya existe el perfil del usuairo hace update, sino create
        if($profile) {
            $profile->update($validated);
        } else{
            if (StudentProfile::where('cuil', $validated['cuil'])->exists()) {
                throw new Exception('Ya existe un perfil con ese CUIL');
            }

            $profile = StudentProfile::create([
                    ...$validated,
                    'user_id' => $userId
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

    // public function update($request, StudentProfile $profile)
    // {
    //     $validated = $request->validated();

    //     $profile->update($validated);

    //     // 🔥 también manejar imágenes en update
    //     if ($request->hasFile('front_document')) {
    //         // opcional: borrar la anterior
    //         if ($profile->front_document) {
    //             Storage::disk('public')->delete($profile->front_document);
    //         }

    //         $profile->front_document = $this->storeImage($request->file('front_document'));
    //     }

    //     if ($request->hasFile('back_document')) {
    //         if ($profile->back_document) {
    //             Storage::disk('public')->delete($profile->back_document);
    //         }

    //         $profile->back_document = $this->storeImage($request->file('back_document'));
    //     }

    //     $profile->save();

    //     return $profile;
    // }

     function storeImage($file) {
        $manager = new ImageManager(new Driver());

        $image = $manager->read($file)
        ->scale(width: 1200) // mantiene proporción
        ->toJpeg(75);

        $path = 'documents/' . uniqid() . '.jpg';

        Storage::disk('public')->put($path, (string) $image);

        return $path;
    }

}
