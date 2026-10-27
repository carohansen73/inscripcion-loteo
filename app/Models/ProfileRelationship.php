<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProfileRelationship extends Model
{
    protected $fillable = [
        'profile_id',
        'related_profile_id',
        'relationship',
    ];

    /* Estudiante
    */
    public function profile()
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * Familiar
     *
     * @return void
     */
    public function relatedProfile()
    {
        return $this->belongsTo(
            Profile::class,
            'related_persona_id'
        );
    }
}
