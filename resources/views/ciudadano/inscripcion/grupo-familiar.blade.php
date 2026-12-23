<x-app-layout>
    <x-inscripcion.marco :paso="$paso">
        <p class="mt-2 text-slate-600">
            {{ config('loteo.grupo_familiar_obligatorio') ? 'Cargá a las personas que forman tu grupo familiar.' : 'Si tenés grupo familiar, cargalo acá. Si no, podés continuar.' }}
        </p>

        <form novalidate class="mt-8 space-y-6" data-grupo-familiar data-obligatorio="{{ config('loteo.grupo_familiar_obligatorio') ? 1 : 0 }}">
            <p data-sin-integrantes class="text-sm text-slate-500">Todavía no cargaste integrantes.</p>

            <div data-lista class="space-y-4"></div>

            <template data-plantilla>
                <x-inscripcion.integrante />
            </template>

            <x-ui.button type="button" variant="outline" data-agregar>+ Agregar integrante</x-ui.button>

            <x-inscripcion.botones :paso="$paso" />
        </form>
    </x-inscripcion.marco>

    @push('scripts')
        @vite('resources/js/pages/grupo-familiar.js')
    @endpush
</x-app-layout>
