<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `users` queda solo con lo de autenticación: el DNI pasa a `people` (se crea una persona por usuario
 * con el DNI que ya tenía) y se agrega `last_login_at`.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('users')->orderBy('id')->each(function (object $user) use ($now) {
            DB::table('people')->insert([
                'user_id' => $user->id,
                'document_type' => 'DNI',
                'document_number' => $user->dni,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['dni']);
            $table->dropColumn('dni');
            $table->timestamp('last_login_at')->nullable()->after('disabled_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('last_login_at');
            $table->string('dni')->nullable()->unique()->after('id');
        });

        DB::table('people')->whereNotNull('user_id')->orderBy('id')->each(function (object $person) {
            DB::table('users')->where('id', $person->user_id)->update(['dni' => $person->document_number]);
        });
    }
};
