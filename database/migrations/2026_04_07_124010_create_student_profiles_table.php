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
        Schema::create('student_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id') //creo el campo
                  ->unique() // 1 a 1
                  ->constrained() //vinculo a users.id
                  ->onDelete('cascade');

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

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_profiles');
    }
};
