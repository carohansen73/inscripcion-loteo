<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * student_profiles fue reemplazada por profiles (+ profile_relationships).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('student_profiles');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('student_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->unique()
                ->constrained()
                ->restrictOnDelete();

            $table->string('phone');
            $table->date('birthday');
            $table->string('marital_state');
            $table->string('occupation');
            $table->decimal('income', 10, 2)->nullable();

            $table->string('street');
            $table->string('number');
            $table->string('floor')->nullable();
            $table->string('apartment')->nullable();
            $table->string('city');
            $table->string('postcode')->nullable();

            $table->string('cuil');
            $table->string('front_document')->nullable();
            $table->string('back_document')->nullable();

            $table->timestamps();
        });
    }
};
