<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inscripcion_id')->constrained('inscripciones')->restrictOnDelete();
            $table->foreignId('tipo_documento_id')->constrained('tipos_documento')->restrictOnDelete();
            // De quién es el documento (el solicitante, un integrante o el garante).
            $table->foreignId('persona_id')->constrained('personas')->restrictOnDelete();

            $table->string('disco', 20);
            $table->string('ruta');
            $table->string('nombre_original');
            $table->string('mime', 100);
            $table->unsignedInteger('tamano_kb');

            $table->string('estado', 15)->default('pendiente'); // pendiente | aprobado | rechazado
            $table->foreignId('revisado_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('fecha_revision')->nullable();
            $table->text('motivo_rechazo')->nullable();

            $table->foreignId('subido_por')->nullable()->constrained('users')->restrictOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['inscripcion_id', 'tipo_documento_id', 'persona_id'], 'documentos_busqueda');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documentos');
    }
};
