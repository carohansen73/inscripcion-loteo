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
        Schema::create('required_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scholarship_id')
                  ->constrained()
                  ->cascadeOnDelete();
            $table->foreignId('file_type_id')
                  ->constrained()
                  ->cascadeOnDelete();
            $table->integer('step')->nullable(); // NULL PARA SEGUIMIENTO
            $table->boolean('is_required');
            $table->string('exclusive_group')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('required_files');
    }
};
