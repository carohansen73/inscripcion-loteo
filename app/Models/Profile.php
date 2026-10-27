<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Profile extends Model
{
    //
    /** @use HasFactory<\Database\Factories\ProfileFactory> */
    use HasFactory;

    /**
     * Campos asignables de manera masiva.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'lastname',

        'user_id',
        'dni', // solo familiares: el DNI del alumno vive en users.dni
        'profile_type',
        'phone',
        'birthday',
        'marital_state',
        'occupation',
        'income',

        'street',
        'number',
        'floor',
        'apartment',
        'city',
        'postcode',

        'cuil',
        'front_document',
        'back_document',
    ];


    /**
     * Campos que Laravel debe castear (convertir).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birthday' => 'date',
            'income' => 'decimal:2'
        ];
    }

    protected $appends = [
        'front_document_url',
        'back_document_url'
    ];

     /*
    |--------------------------------------------------------------------------
    | RELACIONES
    |--------------------------------------------------------------------------
    */

    /**
     * Relación: pertenece a un usuario
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relaciones con familiares
     *
     * @return void
     */
    public function relationships()
    {
        return $this->hasMany(ProfileRelationship::class);
    }



    public function getFrontDocumentUrlAttribute()
    {
        return $this->front_document
            ? asset('storage/' . $this->front_document)
            : null;
    }

    public function getBackDocumentUrlAttribute()
    {
        return $this->back_document
            ? asset('storage/' . $this->back_document)
            : null;
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS
    |--------------------------------------------------------------------------
    */

    /**
     *  Helper
     * Devuelve dirección completa formateada
     */
    public function getFullAddressAttribute()
    {
        return "{$this->street} {$this->number} {$this->floor} {$this->apartment}, {$this->city}";
    }

    public function getDocumentoAttribute()
    {
        return $this->user?->dni ?? $this->dni;
    }
}
