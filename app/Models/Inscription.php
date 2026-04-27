<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Inscription extends Model
{
    /** @use HasFactory<\Database\Factories\InscriptionFactory> */
    use HasFactory;

    /**
     * Campos asignables de manera masiva.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'scholarship_id',
        'year',
        'student_comment',
        'status',
        'admin_id',
        'observation',
    ];

    /**
     * Campos que Laravel debe castear (convertir).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
        ];
    }

    public function getStatusLabelAttribute()
    {
        return \App\Enums\ScholarshipStatus::labels()[$this->status] ?? $this->status;
    }
    //usar asi $scholarship->status_label

    /**
     * Usuario que realizó la inscripción
     *
     * @return void
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Administrador que evaluó la inscripción
     *
     * @return void
     */
    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /**
     * Tipo de beca asociada a la inscripción
     *
     * @return void
     */
    public function scholarship()
    {
        return $this->belongsTo(Scholarship::class);
    }

     /**
     * Relación: datos académicos de la persona que realizó la inscripción.
     */
    public function academic()
    {
        return $this->hasOne(InscriptionAcademic::class);
    }

     /**
     * Relación: una inscripción puede tener muchos archivos asociados
     */
    public function files()
    {
        return $this->hasMany(InscriptionFile::class);
    }
}
