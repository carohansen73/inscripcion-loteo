<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Qué documento se pide, a quién y cuándo. Es fijo por beca, no por año.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scholarship_id')->constrained()->restrictOnDelete();
            $table->foreignId('document_type_id')->constrained()->restrictOnDelete();

            $table->string('subject', 15); // alumno | madre | padre | responsable | hijo
            $table->boolean('is_required')->default(true);
            $table->string('stage', 15)->default('inscripcion'); // inscripcion | seguimiento
            $table->string('applies_to', 15)->default('siempre'); // siempre | renovacion
            $table->text('help_text')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();

            // Nombre corto: el generado automáticamente supera los 64 caracteres de MySQL.
            $table->unique(['scholarship_id', 'document_type_id', 'subject', 'stage'], 'document_requirements_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_requirements');
    }
};
