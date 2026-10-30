<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Quita las tablas del esquema viejo (profiles, inscription_academics, required_files, etc.),
 * que se reemplazan por el diseño de docs/PROPUESTA-ARQUITECTURA.md §3.
 *
 * Los datos no se conservan. El `down()` solo vuelve a crear la estructura vieja, ejecutando
 * las migraciones originales en el orden en que se aplicaron.
 */
return new class extends Migration
{
    /**
     * Migraciones que crearon las tablas viejas, en orden de aplicación.
     *
     * @var list<string>
     */
    private array $original = [
        '2026_04_17_112634_create_scholarships_table',
        '2026_04_17_113439_create_inscriptions_table',
        '2026_04_21_131016_create_inscription_academics_table',
        '2026_04_21_131040_create_file_types_table',
        '2026_04_21_131110_create_inscription_files_table',
        '2026_04_21_152310_create_required_files_table',
        '2026_04_27_132813_add_fields_to_required_files_table',
        '2026_05_19_163344_create_profiles_table',
        '2026_05_19_165426_create_profile_relationships_table',
        '2026_05_20_123125_add_fields_to_inscriptions_table',
    ];

    public function up(): void
    {
        // Primero las que dependen de otras.
        Schema::dropIfExists('inscription_files');
        Schema::dropIfExists('required_files');
        Schema::dropIfExists('inscription_academics');
        Schema::dropIfExists('profile_relationships');
        Schema::dropIfExists('inscriptions');
        Schema::dropIfExists('profiles');
        Schema::dropIfExists('file_types');
        Schema::dropIfExists('scholarships');
    }

    public function down(): void
    {
        foreach ($this->original as $name) {
            (require __DIR__.'/'.$name.'.php')->up();
        }
    }
};
