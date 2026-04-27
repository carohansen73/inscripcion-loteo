<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InscriptionAcademic extends Model
{
    /** @use HasFactory<\Database\Factories\InscriptionAcademicFactory> */
    use HasFactory;

     /**
     * Campos asignables de manera masiva.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'inscription_id',
        'career',
        'career_year',
        'establishment',
        'establishment_city',
        'ticket_price',
        'living_place',
        'owns_car',
    ];

     /**
     * Campos que Laravel debe castear (convertir).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'career_year' => 'integer',
            'ticket_price' => 'decimal:2',
            'owns_car' => 'boolean',
        ];
    }


    /**
     * Relación: pertenece a una inscripción
     */
    public function inscription()
    {
        return $this->belongsTo(Inscription::class);
    }


}


