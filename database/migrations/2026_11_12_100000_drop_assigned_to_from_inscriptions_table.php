<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Saca `inscriptions.assigned_to` ("atendida por"): se decidió no pedirle a los administradores que marquen
 * qué inscripción atienden. Quién revisó cada beca queda solo, en `inscription_scholarships.decided_by`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inscriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_to');
        });
    }

    public function down(): void
    {
        Schema::table('inscriptions', function (Blueprint $table) {
            $table->foreignId('assigned_to')->nullable()->after('applicant_note')->constrained('users')->restrictOnDelete();
        });
    }
};
