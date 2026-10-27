<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProfileRelationship extends Model
{
    public const MOTHER = 'M';

    public const FATHER = 'P';

    protected $fillable = [
        'profile_id',
        'related_profile_id',
        'relationship',
        'is_absent',
        'absence_reason',
        'absence_certificate_url',
    ];

    protected function casts(): array
    {
        return [
            'is_absent' => 'boolean',
        ];
    }

    /**
     * Estudiante
     */
    public function profile()
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * Familiar (null si el progenitor está ausente)
     */
    public function relatedProfile()
    {
        return $this->belongsTo(Profile::class, 'related_profile_id');
    }
}
