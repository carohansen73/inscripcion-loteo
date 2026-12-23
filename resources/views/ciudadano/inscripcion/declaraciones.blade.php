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
        <div class="mt-6 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-slate-700">
            <div class="flex gap-3">
                <x-icons.informacion class="mt-0.5 size-5 shrink-0 text-brand" />
                <div class="space-y-2">
                    <p class="font-semibold text-slate-800">¿Cómo se completan?</p>
                    <ol class="list-decimal space-y-1 pl-5">
                        <li>Descargá cada formulario e imprimilo.</li>
                        <li>Completalo a mano con tinta azul y firmalo.</li>
                        <li>Escanealo o sacale fotos y subilo como <strong>un solo PDF</strong> por declaración.</li>
                    </ol>
                    <p class="text-slate-600">Si tenés dudas o no podés imprimirlos, consultá en la Oficina de Desarrollo Territorial o por WhatsApp.</p>
                </div>
            </div>
        </div>

        <form novalidate class="mt-8 space-y-10">
            <section aria-labelledby="ddjj-titulo" class="space-y-3">
                <h2 id="ddjj-titulo" class="text-lg font-semibold text-slate-800">Declaraciones juradas</h2>
                <x-inscripcion.documentos :titulo="false" :documentos="$declaraciones" />
            </section>

            <section aria-labelledby="menores-titulo" class="space-y-3">
                <div>
                    <h2 id="menores-titulo" class="text-lg font-semibold text-slate-800">Si en tu grupo familiar hay menores de edad</h2>
                    <p class="mt-1 text-sm text-slate-600">Si no hay menores, salteá esta parte.</p>
                </div>
                <x-inscripcion.documentos :titulo="false" :documentos="$menores" />
            </section>

            <p class="rounded-xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200">
                Si alguna declaración es falsa o no cumplís un requisito, la inscripción queda sin efecto.
            </p>

            <x-inscripcion.botones :paso="$paso" />
        </form>
    </x-inscripcion.marco>
</x-app-layout>
