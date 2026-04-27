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
        Schema::create('inscription_academics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inscription_id')
                  ->constrained()
                  ->cascadeOnDelete();
            $table->string('career');
            $table->integer('career_year')->nullable();
            $table->string('establishment');
            $table->string('establishment_city')->nullable();
            $table->decimal('ticket_price', 10, 2)->nullable();
            $table->enum('living_place', ['Alquila', 'Propia'])->nullable();
            $table->boolean('owns_car')->nullable()->default(null);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inscription_academics');
    }
};
