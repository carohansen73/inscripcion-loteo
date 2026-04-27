<?php

namespace App\Services;

use App\Models\FileType;
use App\Models\InscriptionAcademic;
use App\Models\InscriptionFile;
use App\Models\RequiredFile;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class InscriptionAcademicService {


    /***
     * El metodo save decide si hacer create o update, dependiendo si ya tiene un perfil académico o no
     *
     **/
    public function save($inscription, $data, $files = []) {
        return DB::transaction(function () use ($inscription, $data, $files) {

            // 1 Busca si ya existe
            $academic = InscriptionAcademic::where('inscription_id', $inscription->id)->first();

            // 2 Hago create o update segun corresponda
            if ($academic) {
                $academic->update($data);
            } else {
                $academic = InscriptionAcademic::create([
                    ...$data,
                    'inscription_id' => $inscription->id
                ]);
            }

            // 3 Guardo archivos
            $checkValidFileTypes = RequiredFile::where('scholarship_id', $inscription->scholarship_id)
                ->pluck('file_type_id')
                ->toArray();

            foreach ($files as $fileTypeId => $file) {
                // si no hay archivos o no es valido para ese tipo de inscripción lo saltea
                if (!$file || !in_array($fileTypeId, $checkValidFileTypes)) continue;

                $this->manageFiles($inscription->id, $fileTypeId, $file, $inscription);
            }
            return $academic;
        });
    }


    private function manageFiles($inscriptionId, $fileTypeId, $file, $inscription, $period = 'inicial') {

        // Para el nombre dle archivo
        $fileTypeName = Str::slug(FileType::find($fileTypeId)?->name ?? 'archivo');
        $userId = $inscription->user_id;
        $year   = $inscription->year;
        $code   = $inscription->scholarship->code;
        $extension = $file->getClientOriginalExtension();
        $date = now()->timestamp;

        $filename  = "{$code}_{$fileTypeName}_{$inscriptionId}_{$period}_{$date}.{$extension}";
        $directory = "inscriptions/{$userId}/{$year}";

        // Primero guardo el nuevo archivo
        $newPath = $file->storeAs($directory, $filename, 'public');

        // Dsp busco si ya existe ese tipo de archivo
        $existing = InscriptionFile::where('inscription_id', $inscriptionId)
            ->where('file_type_id', $fileTypeId)
            ->where('period', $period)
            ->first();

        $oldPath = $existing?->file_path;

        // update o create registro en DB
        InscriptionFile::updateOrCreate(
            [
                'inscription_id' => $inscriptionId,
                'file_type_id' => $fileTypeId,
                'period'       => $period,
            ],
            [
                'file_path' => $newPath
            ]
        );

        // si existe: borrar archivo físico
        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }
    }

}
