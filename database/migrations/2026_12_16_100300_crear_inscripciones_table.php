<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inscripciones', function (Blueprint $table) {
            $table->id();
            // Número de inscripción: se asigna al enviar y es el identificador público.
            $table->unsignedInteger('numero')->nullable()->unique();

            $table->foreignId('convocatoria_id')->constrained('convocatorias')->restrictOnDelete();
            $table->foreignId('solicitante_id')->constrained('personas')->restrictOnDelete();
            $table->foreignId('garante_id')->nullable()->constrained('personas')->restrictOnDelete();

            $table->string('estado', 15)->default('borrador')->index(); // borrador | en_revision | incompleta | aceptada | rechazada
            $table->string('canal', 15)->default('web'); // web | presencial
            $table->foreignId('cargada_por')->nullable()->constrained('users')->restrictOnDelete(); // quién la cargó, si fue presencial

            $table->dateTime('fecha_aceptacion_pliego')->nullable();
            $table->dateTime('fecha_envio')->nullable()->index();
            $table->text('mensaje_oficina')->nullable(); // lo que ve el solicitante cuando está incompleta o rechazada

            // Algún DNI de esta inscripción figura en otra: se marca para el revisor, sin avisar al usuario.
            $table->boolean('revisar_duplicado')->default(false);

            $table->timestamps();

            $table->unique(['solicitante_id', 'convocatoria_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inscripciones');
    }
};
