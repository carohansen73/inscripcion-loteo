<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cuentas de cobro, que se cargan después de la aprobación. El CBU va cifrado (cast en el modelo),
 * por eso la columna es `text`: el valor cifrado es mucho más largo que los 22 dígitos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->restrictOnDelete(); // titular
            $table->text('cbu');
            $table->foreignId('document_id')->nullable()->constrained('documents')->restrictOnDelete(); // imagen del CBU
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        // `inscriptions` y `payment_accounts` se referencian entre sí (por documents): se cierra el ciclo acá.
        Schema::table('inscriptions', function (Blueprint $table) {
            $table->foreign('payment_account_id')->references('id')->on('payment_accounts')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('inscriptions', function (Blueprint $table) {
            $table->dropForeign(['payment_account_id']);
        });

        Schema::dropIfExists('payment_accounts');
    }
};
