<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cada beca pedida en una inscripción, con su único estado y su decisión.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inscription_scholarships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inscription_id')->constrained()->restrictOnDelete();
            $table->foreignId('scholarship_id')->constrained()->restrictOnDelete();

            // borrador | en_revision | incompleta | aprobada | rechazada | retirada
            $table->string('status', 15)->default('borrador');

            $table->foreignId('decided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_reason')->nullable(); // la ve el alumno
            $table->text('admin_note')->nullable(); // interna

            $table->timestamps();

            $table->unique(['inscription_id', 'scholarship_id']);
            $table->index(['scholarship_id', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inscription_scholarships');
    }
};
