<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RequiredFile extends Model
{

    use HasFactory;

    /**
     * Campos asignables de manera masiva.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'scholarship_id',
        'file_type_id',
        'step',
        'is_required',
        'exclusive_group',
        'period',
    ];

     /**
     * Campos que Laravel debe castear (convertir).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'step' => 'integer',
            'is_required' => 'boolean',
        ];
    }

     /**
     * Relación: pertenece a un tipo de beca
     */
    public function scholarship()
    {
        return $this->belongsTo(Scholarship::class);
    }

    /**
     * Relación: Pertenece a un tipo de archivo
     */
    public function fileType()
    {
        return $this->belongsTo(FileType::class);
    }

}
