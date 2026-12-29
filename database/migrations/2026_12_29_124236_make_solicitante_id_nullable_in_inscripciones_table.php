<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inscripciones', function (Blueprint $table) {
            $table->dropForeign(['solicitante_id']);
            $table->foreignId('solicitante_id')->nullable()->change();
            $table->foreign('solicitante_id')->references('id')->on('personas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('inscripciones', function (Blueprint $table) {
            $table->dropForeign(['solicitante_id']);
            $table->foreignId('solicitante_id')->nullable(false)->change();
            $table->foreign('solicitante_id')->references('id')->on('personas');
        });
    }
};
