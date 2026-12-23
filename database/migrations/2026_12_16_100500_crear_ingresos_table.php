<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Ingresos declarados por cada persona que aporta: el solicitante, integrantes y el garante. */
    public function up(): void
    {
        Schema::create('ingresos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inscripcion_id')->constrained('inscripciones')->restrictOnDelete();
            $table->foreignId('persona_id')->constrained('personas')->restrictOnDelete();

            $table->string('tipo', 25); // dependencia | monotributo_autonomo | informal
            $table->decimal('monto_mensual', 12, 2);
            $table->unsignedSmallInteger('antiguedad_meses')->nullable();

            $table->timestamps();

            $table->unique(['inscripcion_id', 'persona_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingresos');
    }
};
