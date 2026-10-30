<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Qué documentos existen. `owner`: persona (se sube una vez y se reutiliza) o inscripcion (cada año).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('owner', 15); // persona | inscripcion
            $table->string('allowed_formats', 50)->default('pdf,jpg,png');
            $table->unsignedInteger('max_kb')->default(5120);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_types');
    }
};
