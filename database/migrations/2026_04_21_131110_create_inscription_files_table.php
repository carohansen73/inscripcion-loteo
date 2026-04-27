<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('inscription_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inscription_id')
                  ->constrained()
                  ->cascadeOnDelete();
            $table->foreignId('file_type_id')
                  ->constrained()
                  ->restrictOnDelete();
            $table->string('file_path');
            $table->enum('period', ['inicial', 'seguimiento'])->default('inicial');
            $table->timestamps();

            // solo 1 archivo de X tipo por periodo
            $table->unique(['inscription_id', 'file_type_id', 'period']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inscription_files');
    }
};
