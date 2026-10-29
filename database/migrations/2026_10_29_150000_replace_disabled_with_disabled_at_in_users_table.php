<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `disabled` (sí/no) pasa a `disabled_at`: además de saber si está deshabilitado, queda cuándo.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('disabled_at')->nullable()->after('remember_token');
        });

        DB::table('users')->where('disabled', true)->update(['disabled_at' => now()]);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('disabled');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('disabled')->default(false)->after('dni');
        });

        DB::table('users')->whereNotNull('disabled_at')->update(['disabled' => true]);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('disabled_at');
        });
    }
};
