<?php

namespace App\Services;

use App\Models\Inscription;
use App\Models\Institution;
use Illuminate\Support\Facades\DB;

/**
 * Paso "Estudios" del formulario: carrera, año que cursa, institución y ciudad.
 * Todo vive en la inscripción (`inscriptions`), no en la persona.
 *
 * Dónde tocar:
 *  - Qué datos se piden y cómo se validan: StudiesRequest.
 *  - Qué se guarda y cómo se resuelve "Otra" institución: este archivo.
 *  - Qué devuelve la API: StudiesResource.
 */
class EstudiosService
{
    /**
     * Guarda los estudios. Si el alumno eligió "Otra", se busca o se agrega la institución al listado.
     *
     * @param  array<string, mixed>  $datos  Ya validado por StudiesRequest
     */
    public function guardar(Inscription $inscripcion, array $datos): Inscription
    {
        return DB::transaction(function () use ($inscripcion, $datos) {
            $datos['institution_id'] = $datos['institution_id'] === Institution::OTRA
                ? $this->institucionPorNombre($datos['institution_other'])->id
                : (int) $datos['institution_id'];

            unset($datos['institution_other']);

            $inscripcion->update($datos);

            return $inscripcion->refresh();
        });
    }

    /**
     * La institución con ese nombre. Si ya existe una igual (sin distinguir mayúsculas ni tildes,
     * lo resuelve la collation de la base) se usa esa, aunque un admin la haya desactivado, porque el
     * nombre es único; si no existe, se agrega al final del listado.
     */
    private function institucionPorNombre(string $nombre): Institution
    {
        $nombre = trim(preg_replace('/\s+/', ' ', $nombre));

        $existente = Institution::where('name', $nombre)->first();

        if ($existente) {
            return $existente;
        }

        return Institution::create([
            'name' => $nombre,
            'sort' => (int) Institution::max('sort') + 1,
        ]);
    }
}
