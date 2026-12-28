<x-app-layout>
    <x-inscripcion.marco :paso="$paso">
        <p class="mt-2 text-slate-600">Los campos con <span class="text-brand">*</span> son obligatorios.</p>

        <x-inscripcion.ayuda titulo="Antes de completar">
            <ul class="list-disc space-y-1 pl-5">
                <li>Para inscribirte tenés que tener entre 18 y 65 años.</li>
                <li>Tenés que vivir en el distrito de Tres Arroyos hace 5 años o más.</li>
                <li>La residencia se demuestra con el DNI actualizado. Si no alcanza, presentá dos de estos comprobantes con tu domicilio, juntos en un PDF: licencia de conducir, contrato de alquiler, resumen de tarjeta, teléfono, luz, gas, cable o internet.</li>
            </ul>
        </x-inscripcion.ayuda>

        <form novalidate class="mt-8 space-y-8">
            <x-inscripcion.persona />
            <x-inscripcion.documentos formatos=".jpg,.jpeg,.png,.pdf"
                :documentos="['dni_frente' => 'DNI (frente)', 'dni_dorso' => 'DNI (dorso)', 'residencia' => 'Constancia de residencia']" />
            <x-inscripcion.botones :paso="$paso" />
        </form>
    </x-inscripcion.marco>
</x-app-layout>
