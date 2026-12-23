<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Grupo familiar de una inscripción. */
    public function up(): void
    {
        Schema::create('integrantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inscripcion_id')->constrained('inscripciones')->restrictOnDelete();
            $table->foreignId('persona_id')->constrained('personas')->restrictOnDelete();

            $table->string('vinculo', 15); // pareja | hijo | padre_madre | hermano
            $table->boolean('aporta_ingresos')->default(false);

            $table->timestamps();

            $table->unique(['inscripcion_id', 'persona_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integrantes');
    }
};
