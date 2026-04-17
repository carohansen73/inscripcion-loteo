<?php

namespace App\Services;

use App\Enums\ScholarshipStatus;
use App\Models\Inscription;
use App\Models\Scholarship;
use Exception;

class InscriptionService {


    public function create($request){

        $userId = auth()->id();

        // chequear que no haya duplicados
        $existing = Inscription::where('user_id', $userId)
            ->where('scholarship_id', $request['scholarship_id'])
            ->whereYear('created_at', now()->year)
            ->first();

        if ($existing) {
            return $existing;
        }

        $inscription = Inscription::create([
            'user_id' => $userId,
            'scholarship_id' =>  $request['scholarship_id'],
            'year' => now()->year,
            'status' => ScholarshipStatus::EN_PROCESO,
        ]);

        return $inscription;
    }



}
