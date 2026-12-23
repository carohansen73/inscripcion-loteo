<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cualquier persona que aparece en una inscripción: el solicitante, un integrante del grupo familiar o el garante.
     * Solo el solicitante tiene cuenta de acceso (`usuario_id`).
     */
    public function up(): void
    {
        Schema::create('personas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->nullable()->unique()->constrained('users')->restrictOnDelete();

            $table->string('dni', 8)->unique();
            $table->string('cuil', 11)->nullable()->index();

            $table->string('nombre')->nullable();
            $table->string('apellido')->nullable();
            $table->date('fecha_nacimiento')->nullable();
            $table->string('nacionalidad')->nullable();
            $table->string('estado_civil', 20)->nullable();

            $table->string('telefono', 30)->nullable();
            $table->string('email')->nullable();

            $table->string('localidad')->nullable();
            $table->string('calle')->nullable();
            $table->string('numero', 20)->nullable();
            $table->string('piso', 10)->nullable();
            $table->string('departamento', 10)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personas');
    }
};
