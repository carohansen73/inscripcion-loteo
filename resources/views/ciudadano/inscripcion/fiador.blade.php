<x-app-layout>
    <x-inscripcion.marco :paso="$paso">
        <p class="mt-2 text-slate-600">El fiador tiene que cumplir los mismos requisitos que vos y no puede ser jubilado ni pensionado.</p>

        <form novalidate class="mt-8 space-y-8">
            <x-inscripcion.persona prefijo="fiador_" />
            <x-inscripcion.documentos formatos=".jpg,.jpeg,.png,.pdf"
                :documentos="['fiador_dni_frente' => 'DNI (frente)', 'fiador_dni_dorso' => 'DNI (dorso)', 'fiador_ingresos' => 'Comprobante de ingresos']" />
            <x-inscripcion.botones :paso="$paso" />
        </form>
    </x-inscripcion.marco>
</x-app-layout>
