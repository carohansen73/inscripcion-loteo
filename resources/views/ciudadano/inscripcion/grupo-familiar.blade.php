<x-app-layout>
    <x-inscripcion.marco :paso="$paso">
        <p class="text-slate-600">
            {{ config('loteo.grupo_familiar_obligatorio') ? 'Cargá a las personas que forman tu grupo familiar.' : 'Si tenés grupo familiar, cargalo acá. Si no, podés continuar.' }}
        </p>

        <x-slot:ayuda>
            <x-inscripcion.ayuda titulo="¿Quiénes forman tu grupo familiar?">
                <p>Las personas que conviven con vos de forma estable y son:</p>
                <ul class="list-disc space-y-1 pl-5">
                    <li>Tu cónyuge o pareja en unión convivencial (con 2 años de convivencia o hijos en común).</li>
                    <li>Tus padres o tus hijos.</li>
                    <li>Tus hermanos.</li>
                    <li>Personas a tu cargo por guarda, cuidado personal, adopción, tutela o curatela.</li>
                </ul>
                <p>Se admite una sola inscripción por grupo familiar.</p>
            </x-inscripcion.ayuda>
        </x-slot:ayuda>

        <form novalidate class="mt-8 space-y-6" data-grupo-familiar data-mayoria="{{ config('loteo.mayoria_de_edad') }}" data-edad-escolar="{{ config('loteo.edad_escolar') }}" data-siguiente="{{ route('inscripcion.paso', $paso->siguiente()) }}" data-obligatorio="{{ config('loteo.grupo_familiar_obligatorio') ? 1 : 0 }}">
            <p data-form-message role="alert" hidden class="rounded-lg p-3 text-sm"></p>

            <fieldset data-form-body class="space-y-6">
            <p data-sin-integrantes class="text-sm text-slate-500">Todavía no cargaste integrantes.</p>

            <div data-lista class="space-y-4"></div>

            <template data-plantilla>
                <x-inscripcion.integrante />
            </template>

            <x-ui.button type="button" variant="outline" data-agregar>+ Agregar integrante</x-ui.button>
            </fieldset>

            <x-inscripcion.botones :paso="$paso" guardar />
        </form>
    </x-inscripcion.marco>

    @push('scripts')
        @vite('resources/js/pages/grupo-familiar.js')
    @endpush
</x-app-layout>
