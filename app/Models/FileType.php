<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FileType extends Model
{

    use HasFactory;

    /**
    * Campos asignables de manera masiva.
    *
    * @var array<int, string>
    */
    protected $fillable = [
        'name',
        'label',
    ];


     /**
     * Relación: un tipo de archivo puede tener muchos archivos asociados
     */
    public function inscriptionFiles(): HasMany
    {
        return $this->hasMany(InscriptionFile::class);
    }
}
