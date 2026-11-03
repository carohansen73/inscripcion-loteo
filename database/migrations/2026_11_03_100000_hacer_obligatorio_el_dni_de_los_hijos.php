<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * La foto del DNI (frente y dorso) de cada hijo cargado pasa a ser obligatoria.
 *
 * Es una migración de datos: el seeder no pisa filas que ya existen, así que en las bases que
 * ya tenían estos requisitos como opcionales hay que cambiarlos acá.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('document_requirements')->where('subject', 'hijo')->update(['is_required' => true]);
    }

    public function down(): void
    {
        DB::table('document_requirements')->where('subject', 'hijo')->update(['is_required' => false]);
    }
};
