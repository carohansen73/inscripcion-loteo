<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('convocatorias', function (Blueprint $table) {
            $table->boolean('listado_publicado')->default(false)->after('cerrada_manualmente');
            $table->timestamp('listado_publicado_at')->nullable()->after('listado_publicado');
        });
    }

    public function down(): void
    {
        Schema::table('convocatorias', function (Blueprint $table) {
            $table->dropColumn(['listado_publicado', 'listado_publicado_at']);
        });
    }
};
