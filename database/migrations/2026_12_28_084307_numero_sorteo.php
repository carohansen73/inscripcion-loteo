<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inscripciones', function (Blueprint $table) {
            $table->unsignedInteger('numero_sorteo')->nullable()->after('estado');
            $table->timestamp('numero_asignado_at')->nullable()->after('numero_sorteo');
            $table->foreignId('numero_asignado_por')
                ->nullable()
                ->after('numero_asignado_at')
                ->constrained('users')
                ->nullOnDelete();

            $table->unique(['convocatoria_id', 'numero_sorteo'], 'inscripciones_convocatoria_numero_unique');
        });
    }

    public function down(): void
    {
        Schema::table('inscripciones', function (Blueprint $table) {
            $table->dropUnique('inscripciones_convocatoria_numero_unique');
            $table->dropConstrainedForeignId('numero_asignado_por');
            $table->dropColumn(['numero_sorteo', 'numero_asignado_at']);
        });
    }
};
