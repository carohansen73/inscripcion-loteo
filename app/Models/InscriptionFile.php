<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InscriptionFile extends Model
{


    use HasFactory;

    /**
     * Campos asignables de manera masiva.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'inscription_id',
        'file_type_id',
        'file_path',
    ];


    /**
     * Relación: pertenece a una inscripción
     */
    public function inscription()
    {
        return $this->belongsTo(Inscription::class);
    }

    /**
     * Relación: Pertenece a un tipo de archivo
     */
    public function fileType()
    {
        return $this->belongsTo(FileType::class);
    }

}
