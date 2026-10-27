<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('profile_relationships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')
                ->constrained('profiles')
                ->cascadeOnDelete(); // Perfil del estudiante

            $table->foreignId('related_profile_id')
                ->nullable() // Null si no tiene madre/madre
                ->constrained('profiles')
                ->cascadeOnDelete(); // Perfil de madre/padre/hijo

            $table->enum('relationship', [
                'M', // madre
                'P', // padre
                'R', // responsable cobro (lo hago en inscriptions siempre?)
                'H', // hijo
            ]);

            // Si no tiene algun progenitor:
            $table->boolean('is_absent')->default(false);
            $table->enum('absence_reason', [
                'fallecido',
                'no_relacion',
            ])->nullable();
            $table->string('absence_certificate_url')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profile_relationships');
    }
};
