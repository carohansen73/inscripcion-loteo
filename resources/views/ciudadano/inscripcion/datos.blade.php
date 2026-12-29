<x-app-layout>
    <x-inscripcion.marco :paso="$paso">
        <p class="text-slate-600">Los campos con <span class="text-brand">*</span> son obligatorios.</p>

        <x-slot:ayuda>
            <x-inscripcion.ayuda titulo="Antes de completar">
                <ul class="list-disc space-y-1 pl-5">
                    <li>Para inscribirte tenés que tener entre 18 y 65 años.</li>
                    <li>Tenés que vivir en el distrito de Tres Arroyos hace 5 años o más.</li>
                    <li>La residencia se demuestra con el DNI actualizado. Si tu DNI no la acredita, subí dos comprobantes en «Constancia de residencia».</li>
                </ul>
            </x-inscripcion.ayuda>
        </x-slot:ayuda>

        <form novalidate class="mt-8 space-y-8" data-datos data-siguiente="{{ route('inscripcion.paso', $paso->siguiente()) }}">
            <p data-form-message role="alert" hidden class="rounded-lg p-3 text-sm"></p>

            <fieldset data-form-body class="space-y-8">
                <x-inscripcion.persona cuenta-bloqueada />
            </fieldset>

            {{-- Los archivos todavía no se guardan. --}}
            <div data-no-enviar>
            {{-- La residencia (pliego, punto 3.2) se pide solo si el DNI no alcanza: dos comprobantes distintos. --}}
            <x-inscripcion.documentos formatos=".jpg,.jpeg,.png,.pdf" :documentos="[
                'dni_frente' => 'DNI (frente)',
                'dni_dorso' => 'DNI (dorso)',
                'residencia' => [
                    'nombre' => 'Constancia de residencia (solo si tu DNI no la acredita)',
                    'ayuda' => 'Subí dos comprobantes distintos que muestren tu domicilio: licencia de conducir, contrato de alquiler, resumen de tarjeta, teléfono, luz, gas, cable o internet.',
                    'cantidad' => 2,
                ],
            ]" />
            </div>

            <x-inscripcion.botones :paso="$paso" guardar />
        </form>
    </x-inscripcion.marco>

    @push('scripts')
        @vite('resources/js/pages/datos.js')
    @endpush
</x-app-layout>
