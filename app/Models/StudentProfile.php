<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentProfile extends Model
{
    /** @use HasFactory<\Database\Factories\StudentProfileFactory> */
    use HasFactory;

    /**
     * Campos asignables de manera masiva.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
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

    /**
     * Relación: pertenece a un usuario
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Accessor
     * Devuelve el nombre completo del usuario
     */
    // public function getFullNameAttribute()
    // {
    //     return $this->user->name . ' ' . $this->user->lastname;
    // }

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

    /**
     *  Helper
     * Devuelve dirección completa formateada
     */
    public function getFullAddressAttribute()
    {
        return "{$this->street} {$this->number}, {$this->city}";
    }

}
