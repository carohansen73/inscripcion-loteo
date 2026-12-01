<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historial de becas del sitio viejo: una fila por alumno, año en que cobró la beca y tipo de beca (solo las aprobadas).
 * Se carga una sola vez con `php artisan becas:importar-historial` y después no se modifica; lo ven solo los
 * administradores, en el detalle de la inscripción. Los años nuevos NO se copian acá: salen de las inscripciones.
 *
 * - `document_number`: se enlaza con `people.document_number` (el sitio viejo no tiene personas, solo DNI).
 * - `year`: año en que se cobró la beca (no el de la inscripción, que fue a fin del año anterior).
 * - `type`: `study` o `transport` (valores de `App\Enums\ScholarshipType`).
 * - `career`, `career_year`, `institution`, `ticket_price`: tal como los escribió el alumno (texto libre en el sitio viejo).
 * - `backup`: respaldo de lo que declaró (ocupación e ingresos del alumno, de la madre y del padre, vivienda). No se muestra en pantalla.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scholarship_history', function (Blueprint $table) {
            $table->id();

            $table->string('document_number', 20);
            $table->string('cuil', 13)->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->date('birth_date')->nullable();

            $table->unsignedSmallInteger('year');
            $table->string('type', 10);

            $table->string('career')->nullable();
            $table->string('career_year', 50)->nullable();
            $table->string('institution')->nullable();
            $table->string('establishment_city')->nullable();
            $table->string('ticket_price', 100)->nullable();

            $table->json('backup')->nullable();

            $table->timestamps();

            $table->unique(['document_number', 'year', 'type'], 'scholarship_history_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_history');
    }
};
