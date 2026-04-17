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
        Schema::create('inscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                  ->constrained() //vinculo a users.id
                  ->restrictOnDelete();
            $table->foreignId('scholarship_id')
                  ->constrained() //vinculo
                  ->restrictOnDelete();
            $table->integer('year');
            $table->longText('student_comment')->nullable();
            $table->string('status', 30);
            $table->foreignId('admin_id')
                  ->nullable()
                  ->constrained('users') //vinculo a users.id
                  ->nullOnDelete();
            $table->longText('observation')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inscriptions');
    }
};
