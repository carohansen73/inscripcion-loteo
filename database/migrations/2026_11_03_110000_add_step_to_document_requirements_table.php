<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Agrega a cada requisito el paso del formulario donde se pide el documento
 * (identidad, estudios, madre, padre, responsable o extra). Vacío = no se pide en el formulario
 * de inscripción (seguimiento de mitad de año).
 *
 * Los requisitos que ya estaban cargados se completan acá, con las mismas reglas que usa el seeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_requirements', function (Blueprint $table) {
            $table->string('step', 15)->nullable()->after('stage');
        });

        $requisitos = DB::table('document_requirements')
            ->join('scholarships', 'scholarships.id', '=', 'document_requirements.scholarship_id')
            ->join('document_types', 'document_types.id', '=', 'document_requirements.document_type_id')
            ->where('document_requirements.stage', 'inscripcion')
            ->get([
                'document_requirements.id',
                'scholarships.code as beca',
                'document_types.code as documento',
                'document_requirements.subject as sujeto',
            ]);

        foreach ($requisitos as $requisito) {
            DB::table('document_requirements')
                ->where('id', $requisito->id)
                ->update(['step' => $this->pasoDe($requisito->beca, $requisito->documento, $requisito->sujeto)]);
        }
    }

    public function down(): void
    {
        Schema::table('document_requirements', function (Blueprint $table) {
            $table->dropColumn('step');
        });
    }

    private function pasoDe(string $beca, string $documento, string $sujeto): string
    {
        // Madre, padre e hijos tienen todo en su propia pantalla. En Transporte la persona
        // (madre, padre o responsable) se carga en el paso "responsable".
        if ($sujeto === 'hijo') {
            return 'identidad';
        }

        if ($sujeto !== 'alumno') {
            return $beca === 'transport' ? 'responsable' : $sujeto;
        }

        return match ($documento) {
            'dni_front', 'dni_back' => 'identidad',
            'income_proof' => 'extra',
            // Estudio tiene paso "extra" y Transporte no: ahí "otros" va con los estudios.
            'other' => $beca === 'study' ? 'extra' : 'estudios',
            default => 'estudios',
        };
    }
};
