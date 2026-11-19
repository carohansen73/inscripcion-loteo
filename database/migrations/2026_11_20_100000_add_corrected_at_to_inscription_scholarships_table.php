<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `corrected_at`: cuándo el alumno volvió a enviar una beca que estaba "incompleta" (después de que la administración le
 * pidió correcciones). Sirve para marcarle a la administración que esa inscripción tiene cambios para revisar. No es un
 * estado nuevo: la beca vuelve a "en revisión" y esta fecha la distingue de una recién enviada. Se borra cuando la
 * administración vuelve a decidir sobre la beca.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inscription_scholarships', function (Blueprint $table) {
            $table->timestamp('corrected_at')->nullable()->after('decided_at');
        });
    }

    public function down(): void
    {
        Schema::table('inscription_scholarships', function (Blueprint $table) {
            $table->dropColumn('corrected_at');
        });
    }
};
