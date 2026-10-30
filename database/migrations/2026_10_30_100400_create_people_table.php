<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Datos fijos de cualquier persona (alumno, madre, padre, responsable, hijo).
 * Lo que se declara cada año vive en `inscriptions` y sus tablas hijas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->restrictOnDelete();

            $table->string('document_type', 10)->default('DNI');
            $table->string('document_number', 20);
            $table->string('cuil', 13)->nullable()->index();

            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('sex', 1)->nullable();
            $table->string('marital_status', 20)->nullable();

            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();

            $table->string('street')->nullable();
            $table->string('street_number', 20)->nullable();
            $table->string('floor', 10)->nullable();
            $table->string('apartment', 10)->nullable();
            $table->string('city')->nullable();
            $table->string('postal_code', 10)->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['document_type', 'document_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('people');
    }
};
