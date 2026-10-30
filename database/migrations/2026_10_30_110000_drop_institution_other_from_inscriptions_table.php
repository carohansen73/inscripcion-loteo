<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Otra" institución ya no se guarda como texto aparte: el nombre que escribe el alumno se agrega
 * al listado (`institutions`) y la inscripción apunta a esa fila.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inscriptions', function (Blueprint $table) {
            $table->dropColumn('institution_other');
        });
    }

    public function down(): void
    {
        Schema::table('inscriptions', function (Blueprint $table) {
            $table->string('institution_other')->nullable()->after('institution_id');
        });
    }
};
