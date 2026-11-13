<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Saca el vínculo "responsable": una tutora o un tutor se carga como "madre o tutora" o "padre o tutor", así
 * los datos de Transporte se reutilizan en Estudio. El paso de Transporte pasa a llamarse "progenitor".
 *
 * Son datos, no estructura: las tablas no cambian. Antes del lanzamiento casi no hay nada que convertir, pero
 * las bases que ya tienen filas con los valores viejos no las podrían leer (el enum ya no los conoce):
 *  - `document_requirements`: se borran los requisitos del sujeto "responsable" (sobraban: el paso de Transporte
 *    ya pide los documentos de madre y de padre) y el paso "responsable" pasa a "progenitor";
 *  - `household_members`: lo cargado como responsable pasa a madre o a padre (el primero que esté libre en esa
 *    inscripción; si los dos están ocupados, esa fila se borra);
 *  - `documents`: el sujeto "responsable" pasa a "madre" (solo sirve para distinguir comprobantes de ausencia).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('document_requirements')->where('subject', 'responsable')->delete();
        DB::table('document_requirements')->where('step', 'responsable')->update(['step' => 'progenitor']);

        foreach (DB::table('household_members')->where('relationship', 'responsable')->get() as $miembro) {
            $ocupados = DB::table('household_members')
                ->where('inscription_id', $miembro->inscription_id)
                ->whereIn('relationship', ['madre', 'padre'])
                ->pluck('relationship')
                ->all();

            $libre = collect(['madre', 'padre'])->first(fn (string $vinculo) => ! in_array($vinculo, $ocupados, true));

            $libre === null
                ? DB::table('household_members')->where('id', $miembro->id)->delete()
                : DB::table('household_members')->where('id', $miembro->id)->update(['relationship' => $libre]);
        }

        DB::table('documents')->where('subject', 'responsable')->update(['subject' => 'madre']);
    }

    /**
     * Solo se puede devolver el nombre del paso: lo que se borró o se convirtió no se recupera (no había datos
     * reales cuando se hizo este cambio).
     */
    public function down(): void
    {
        DB::table('document_requirements')->where('step', 'progenitor')->update(['step' => 'responsable']);
    }
};
