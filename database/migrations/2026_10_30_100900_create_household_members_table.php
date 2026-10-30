<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Grupo familiar declarado en una inscripción. Los datos personales viven en `people`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('household_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inscription_id')->constrained()->restrictOnDelete();
            $table->foreignId('person_id')->nullable()->constrained('people')->restrictOnDelete(); // null si está ausente

            $table->string('relationship', 15); // madre | padre | responsable | hijo
            $table->boolean('is_absent')->default(false);
            $table->string('absence_reason', 15)->nullable(); // fallecido | sin_vinculo

            // Se escriben a mano cada año; solo si la beca los exige.
            $table->string('occupation')->nullable();
            $table->decimal('declared_income', 12, 2)->nullable();

            $table->timestamps();

            $table->unique(['inscription_id', 'person_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('household_members');
    }
};
