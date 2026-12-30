<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Una persona puede tener varios ingresos (ej. un empleo fijo y además un emprendimiento). */
    public function up(): void
    {
        Schema::table('ingresos', function (Blueprint $table) {
            // Primero el índice común: MySQL necesita uno para la clave foránea antes de borrar el único.
            $table->index(['inscripcion_id', 'persona_id']);
            $table->dropUnique(['inscripcion_id', 'persona_id']);
        });
    }

    public function down(): void
    {
        Schema::table('ingresos', function (Blueprint $table) {
            $table->unique(['inscripcion_id', 'persona_id']);
            $table->dropIndex(['inscripcion_id', 'persona_id']);
        });
    }
};
