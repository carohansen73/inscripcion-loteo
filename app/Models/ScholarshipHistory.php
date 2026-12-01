<?php

namespace App\Models;

use App\Enums\ScholarshipType;
use Database\Factories\ScholarshipHistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Una beca aprobada en el sitio viejo (2023 a 2026): quién, en qué año la cobró, de qué tipo y qué estudiaba.
 * Se importó una sola vez desde el sitio viejo (el código de esa importación ya se borró) y solo se lee: se muestra a los administradores en el detalle
 * de la inscripción (`HistorialDelAlumnoService`). No tiene relación con `people`: se busca por DNI.
 */
class ScholarshipHistory extends Model
{
    /** @use HasFactory<ScholarshipHistoryFactory> */
    use HasFactory;

    protected $table = 'scholarship_history';

    /** @var list<string> */
    protected $fillable = [
        'document_number',
        'cuil',
        'first_name',
        'last_name',
        'birth_date',
        'year',
        'type',
        'career',
        'career_year',
        'institution',
        'establishment_city',
        'ticket_price',
        'backup',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'year' => 'integer',
            'type' => ScholarshipType::class,
            'backup' => 'array',
        ];
    }
}
