{{--
    Paso Fiador. Los requisitos salen del pliego, punto 9 (y la intimación al garante, del punto de atrasos en el pago).
    La declaración jurada del fiador se sube en el paso Declaraciones.
--}}
<x-app-layout>
    <x-inscripcion.marco :paso="$paso">
        <div class="mt-6 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-slate-700">
            <div class="flex gap-3">
                <x-icons.informacion class="mt-0.5 size-5 shrink-0 text-brand" />
                <div class="space-y-2">
                    <p class="font-semibold text-slate-800">¿Quién puede ser tu fiador?</p>
                    <p>Es la persona que garantiza el pago del lote si vos no podés pagarlo. Tiene que:</p>
                    <ul class="list-disc space-y-1 pl-5">
                        <li>Cumplir los mismos requisitos que vos: tener entre 18 y 65 años, vivir hace al menos 5 años en el distrito de Tres Arroyos y demostrar ingresos suficientes.</li>
                        <li>No ser jubilado ni pensionado.</li>
                        <li>No ser una de las personas que firman la compra del lote con vos (por ejemplo, tu pareja si compran juntos).</li>
                    </ul>
                    <p class="text-slate-600">Si hay un atraso de más de 2 cuotas, la Municipalidad le reclama el pago al fiador.</p>
                </div>
            </div>
        </div>

        <form novalidate class="mt-8 space-y-8">
            <section aria-labelledby="fiador-datos-titulo" class="space-y-4">
                <h2 id="fiador-datos-titulo" class="text-lg font-semibold text-slate-800">Datos del fiador</h2>
                <x-inscripcion.persona prefijo="fiador_" />
            </section>

            <section aria-labelledby="fiador-docs-titulo" class="space-y-3">
                <h2 id="fiador-docs-titulo" class="text-lg font-semibold text-slate-800">Documentación del fiador</h2>
                <p class="text-sm text-slate-600">
                    Su declaración jurada como fiador la subís después, en el paso
                    <a href="{{ route('inscripcion.paso', \App\Enums\PasoInscripcion::Declaraciones) }}" class="font-medium text-brand underline underline-offset-2 hover:text-brand-strong">Declaraciones</a>.
                </p>
                <x-inscripcion.documentos :titulo="false" formatos=".jpg,.jpeg,.png,.pdf" :documentos="[
                    'fiador_dni_frente' => 'DNI del fiador (frente)',
                    'fiador_dni_dorso' => 'DNI del fiador (dorso)',
                    'fiador_ingresos' => [
                        'nombre' => 'Comprobante de ingresos del fiador',
                        'ayuda' => 'Lo mismo que pedimos para tus ingresos: recibos de sueldo de los últimos 3 meses, certificación contable o planilla de testigos. Si son varios archivos, juntalos en un solo PDF.',
                    ],
                ]" />
            </section>

            <x-inscripcion.botones :paso="$paso" />
        </form>
    </x-inscripcion.marco>
</x-app-layout>
