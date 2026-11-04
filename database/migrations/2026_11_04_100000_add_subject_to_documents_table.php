<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Para quién se subió el documento (alumno, madre, padre, responsable o hijo).
 *
 * Hace falta porque el comprobante de que un progenitor no está (acta de defunción o declaración
 * jurada) queda a nombre del alumno: sin este dato no se podría distinguir el de la madre del del padre.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->string('subject', 15)->nullable()->after('stage');
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn('subject');
        });
    }
};
