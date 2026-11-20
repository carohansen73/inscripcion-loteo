<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `parent_member_id`: cuál de los familiares ya cargados (la madre o el padre) eligió el alumno menor para su beca de
 * Transporte. Los datos de la persona se cargan una sola vez y se comparten con Estudio; esto solo dice a quién
 * muestra la ficha de Transporte. Si se borra al familiar, queda sin elegir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inscription_scholarships', function (Blueprint $table) {
            $table->foreignId('parent_member_id')->nullable()->after('corrected_at')
                ->constrained('household_members')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('inscription_scholarships', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_member_id');
        });
    }
};
