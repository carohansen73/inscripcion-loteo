<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inscripción del alumno en una convocatoria (lo común a las dos becas). No tiene estado:
 * el estado está en cada beca pedida (`inscription_scholarships`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inscriptions', function (Blueprint $table) {
            $table->id();
            // Número visible (p. ej. BEC-2026-000123). Se arma con el id, por eso se completa después de crear.
            $table->string('reference')->nullable()->unique();

            $table->foreignId('call_id')->constrained()->restrictOnDelete();
            $table->foreignId('applicant_person_id')->constrained('people')->restrictOnDelete();

            // Cuenta de cobro: la clave foránea se agrega en la migración de payment_accounts (dependen entre sí).
            $table->unsignedBigInteger('payment_account_id')->nullable();

            // Estudios
            $table->string('career')->nullable();
            $table->string('career_year', 30)->nullable();
            $table->foreignId('institution_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('institution_other')->nullable();
            $table->string('establishment_city')->nullable();

            // Situación (según la beca)
            $table->string('housing', 15)->nullable();
            $table->boolean('has_vehicle')->nullable();
            $table->decimal('ticket_price', 10, 2)->nullable();
            $table->string('occupation')->nullable();
            $table->decimal('declared_income', 12, 2)->nullable();

            $table->json('snapshot')->nullable();
            $table->text('applicant_note')->nullable();

            $table->foreignId('assigned_to')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('submitted_at')->nullable()->index();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['applicant_person_id', 'call_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inscriptions');
    }
};
