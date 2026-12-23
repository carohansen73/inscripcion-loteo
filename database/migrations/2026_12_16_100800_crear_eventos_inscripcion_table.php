<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Historial de una inscripción: cambios de estado y mensajes de la oficina. */
    public function up(): void
    {
        Schema::create('eventos_inscripcion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inscripcion_id')->constrained('inscripciones')->restrictOnDelete();

            $table->string('tipo', 30);
            $table->string('desde')->nullable();
            $table->string('hasta')->nullable();
            $table->text('mensaje')->nullable();
            $table->boolean('visible_para_solicitante')->default(false);

            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('fecha')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos_inscripcion');
    }
};
