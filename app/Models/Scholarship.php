<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Scholarship extends Model
{
      /**
     * Campos asignables de manera masiva.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'type',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'code' => 'char:1'
        ];
    }
}
