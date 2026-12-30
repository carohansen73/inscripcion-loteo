<x-app-layout>
    <x-inscripcion.marco :paso="$paso">
        <x-slot:ayuda>
            <x-inscripcion.ayuda titulo="¿Quién puede ser tu fiador?">
                <ul class="list-disc space-y-1 pl-5">
                    <li>Tiene que cumplir los mismos requisitos que vos.</li>
                    <li>No puede ser jubilado ni pensionado.</li>
                    <li>No puede ser una de las personas que figuran como compradoras del lote.</li>
                    <li>Si se atrasan 2 cuotas, la Municipalidad le reclama el pago.</li>
                </ul>
            </x-inscripcion.ayuda>
        </x-slot:ayuda>

        <form novalidate class="space-y-8">
            <x-inscripcion.pasos.fiador />
            <x-inscripcion.botones :paso="$paso" />
        </form>
    </x-inscripcion.marco>
</x-app-layout>
