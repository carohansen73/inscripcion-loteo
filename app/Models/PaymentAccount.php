<?php

namespace App\Models;

use App\Enums\AccountStatus;
use Database\Factories\PaymentAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cuenta de cobro, que se carga después de la aprobación. El CBU se guarda cifrado.
 *
 * `status`, `reviewed_by`, `reviewed_at` y `rejection_reason` son la revisión de la administración (ver
 * `RevisionCuentasService`): se escriben con `forceFill`, nunca desde un formulario.
 */
class PaymentAccount extends Model
{
    /** @use HasFactory<PaymentAccountFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'person_id',
        'cbu',
        'document_id',
        'created_by',
    ];

    /** El CBU no sale en arrays ni en JSON. */
    protected $hidden = [
        'cbu',
    ];

    protected function casts(): array
    {
        return [
            'cbu' => 'encrypted',
            'status' => AccountStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Titular de la cuenta.
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /**
     * Imagen del CBU.
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Quién la verificó o la rechazó.
     */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
