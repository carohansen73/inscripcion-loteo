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
        Schema::table('required_files', function (Blueprint $table) {
            $table->enum('period', ['inicial', 'seguimiento'])->default('inicial');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('required_files', function (Blueprint $table) {
            $table->dropColumn(['period']);
        });
    }
};
