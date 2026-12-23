<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoDocumento extends Model
{
    protected $table = 'tipos_documento';

    protected $fillable = ['codigo', 'nombre', 'descripcion', 'formatos', 'max_kb'];

    public function documentos(): HasMany
    {
        return $this->hasMany(Documento::class);
    }
}
