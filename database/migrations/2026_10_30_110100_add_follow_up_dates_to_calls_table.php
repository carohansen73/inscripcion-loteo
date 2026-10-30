<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ventana del seguimiento de mitad de año (solo Estudio). Es de la convocatoria en la que el alumno
 * se inscribió: el seguimiento de la convocatoria 2026 se hace en julio de 2027.
 * Opcionales: si faltan, el seguimiento está cerrado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calls', function (Blueprint $table) {
            $table->dateTime('follow_up_opens_at')->nullable()->after('closes_at');
            $table->dateTime('follow_up_closes_at')->nullable()->after('follow_up_opens_at');
        });
    }

    public function down(): void
    {
        Schema::table('calls', function (Blueprint $table) {
            $table->dropColumn(['follow_up_opens_at', 'follow_up_closes_at']);
        });
    }
};
