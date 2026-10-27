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
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();


            $table->foreignId('user_id') //creo el campo
                  ->nullable() // Nulo para familiares
                  ->unique() // 1 a 1
                  ->constrained() //vinculo a users.id
                  ->restrictOnDelete();

            $table->string('dni')->nullable()->unique(); // solo para familiares
            $table->string('cuil');

            $table->string('name');
            $table->string('lastname');

            $table->string('phone')->nullable();
            $table->date('birthday')->nullable();
            $table->string('marital_state')->nullable();
            $table->string('occupation')->nullable();
            $table->decimal('income', 10, 2)->nullable();

            $table->string('street')->nullable();
            $table->string('number')->nullable();
            $table->string('floor')->nullable();
            $table->string('apartment')->nullable();
            $table->string('city')->nullable();
            $table->string('postcode')->nullable();

            $table->string('front_document')->nullable();
            $table->string('back_document')->nullable();

            $table->enum('profile_type', [
                'student',
                'parent',
            ])->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
