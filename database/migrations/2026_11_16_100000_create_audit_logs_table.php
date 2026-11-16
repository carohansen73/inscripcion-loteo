<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Auditoría: quién hizo qué cambio importante en el panel (usuarios, roles, permisos, fechas de las convocatorias y
 * descargas de archivos con datos). Un registro por hecho, que nunca se modifica ni se borra.
 *
 * - `actor_id`: quién lo hizo.
 * - `event`: qué pasó (valores de `App\Enums\AuditEvent`).
 * - `subject_type` / `subject_id`: sobre qué o quién (un usuario, una convocatoria); vacío si no aplica (una descarga).
 * - `data`: el detalle (rol de antes y de después, fechas, cantidad de filas...). Nunca datos personales de los alumnos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();

            $table->string('event', 50)->index();
            $table->string('subject_type', 30)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('data')->nullable();

            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
