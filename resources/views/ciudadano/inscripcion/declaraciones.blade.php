{{--
    Paso Declaraciones. Orden y nombres según el pliego (punto 5, letras d a l). Cómo completarlas: punto 4
    ("Presentación digital": descargar, imprimir, completar a mano en tinta azul, firmar y subir un único PDF por punto).

    Formularios para descargar: si existe public/formularios/{codigo}.pdf, aparece el link "Descargar el formulario".
    Cuando la oficina pase los modelos, alcanza con copiarlos ahí con ese nombre (ej. public/formularios/ddjj_inmuebles.pdf).
--}}
@php
    $conModelo = function (array $documentos) {
        foreach ($documentos as $codigo => &$documento) {
            $documento = (is_array($documento) ? $documento : ['nombre' => $documento]);
            if (file_exists(public_path("formularios/{$codigo}.pdf"))) {
                $documento['modelo'] = asset("formularios/{$codigo}.pdf");
            }
        }

        return $documentos;
    };

    $declaraciones = $conModelo([
        'ddjj_inmuebles' => [
            'nombre' => 'Declaración jurada de bienes inmuebles',
            'ayuda' => 'Que ningún mayor de edad de tu grupo familiar es dueño de un inmueble en la provincia de Buenos Aires.',
        ],
        'ddjj_planes_vivienda' => [
            'nombre' => 'Declaración jurada de no ser beneficiario de planes de vivienda',
            'ayuda' => 'Ni vos ni nadie de tu grupo familiar.',
        ],
        'ddjj_ingresos' => [
            'nombre' => 'Declaración jurada de ingresos',
            'ayuda' => 'La certificación de ingresos o la planilla de testigos ya la subiste en el paso Ingresos.',
        ],
        'ddjj_garante' => [
            'nombre' => 'Declaración jurada del fiador',
            'ayuda' => 'La firma tu fiador. Su DNI y sus ingresos ya los subiste en el paso Fiador.',
        ],
        'ddjj_domicilio' => 'Declaración jurada de constitución de domicilio',
        'ddjj_construccion' => [
            'nombre' => 'Declaración jurada de compromiso de construcción',
            'ayuda' => 'El compromiso de construir en el lote tu vivienda única.',
        ],
        'ddjj_forma_de_pago' => 'Declaración jurada de aceptación de la forma de pago',
    ]);

    $menores = $conModelo([
        'alumno_regular' => [
            'nombre' => 'Constancia de alumno regular',
            'ayuda' => 'De cada menor de edad de tu grupo familiar. Si son varias, juntalas en un solo PDF.',
        ],
        'ddjj_excepcion' => [
            'nombre' => 'Declaración jurada de excepción de inscripción',
            'ayuda' => 'Solo si un menor forma parte de más de un grupo familiar (por ejemplo, vive en dos casas).',
        ],
    ]);
@endphp

<x-app-layout>
    <x-inscripcion.marco :paso="$paso">
        <p class="text-slate-600">Subí cada declaración completada y firmada.</p>

        <x-slot:ayuda>
            <x-inscripcion.ayuda titulo="Cómo presentar las declaraciones">
                <ul class="list-disc space-y-1 pl-5">
                    <li>Descargá e imprimí cada formulario.</li>
                    <li>Completalo de puño y letra y firmalo con tinta azul.</li>
                    <li>Escanealo y subí un PDF por cada declaración.</li>
                </ul>
                <p>Una declaración falsa deja sin efecto la inscripción.</p>
            </x-inscripcion.ayuda>
        </x-slot:ayuda>

            <x-inscripcion.botones :paso="$paso" />
        </form>
    </x-inscripcion.marco>
</x-app-layout>
