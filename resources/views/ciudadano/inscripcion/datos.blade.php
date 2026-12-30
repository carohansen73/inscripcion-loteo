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

        <form novalidate class="mt-8 space-y-8">
            <x-inscripcion.pasos.datos />
            <x-inscripcion.botones :paso="$paso" />
        </form>
    </x-inscripcion.marco>
</x-app-layout>
