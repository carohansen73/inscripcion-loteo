<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Quién hizo qué (cambios importantes y descargas de documentos). */
    public function up(): void
    {
        Schema::create('auditoria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();

            $table->string('evento', 50)->index();
            $table->string('sujeto_tipo', 30)->nullable();
            $table->unsignedBigInteger('sujeto_id')->nullable();
            $table->json('datos')->nullable();

            $table->timestamp('fecha')->useCurrent()->index();

            $table->index(['sujeto_tipo', 'sujeto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoria');
    }
};
