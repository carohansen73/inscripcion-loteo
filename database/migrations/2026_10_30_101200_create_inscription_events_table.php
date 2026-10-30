<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historial de cada inscripción. Las notas internas y quién actuó no se muestran al alumno.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inscription_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inscription_id')->constrained()->restrictOnDelete();
            $table->foreignId('inscription_scholarship_id')->nullable()->constrained()->restrictOnDelete();

            $table->string('type', 30);
            $table->string('from_value')->nullable();
            $table->string('to_value')->nullable();
            $table->text('message')->nullable();
            $table->boolean('visible_to_applicant')->default(false);

            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inscription_events');
    }
};
