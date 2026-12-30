<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('admin.personas.show', $persona) }}" class="text-sm text-gray-500 hover:text-gray-700">← Volver al perfil</a>
        <h2 class="mt-1 text-xl font-semibold leading-tight text-gray-800">Editar datos de {{ $persona->nombre_completo ?? 'DNI '.$persona->dni }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl space-y-6 px-5 sm:px-6 lg:px-8">
            <x-admin.avisos />

            <form method="POST" action="{{ route('admin.personas.update', $persona) }}" novalidate class="space-y-8 rounded-lg bg-white p-6 shadow-sm">
                @csrf
                @method('PATCH')

                <x-inscripcion.persona :persona="$persona" />

                @if ($persona->usuario_id)
                    <p class="text-sm text-gray-500">El email de acá es el de contacto. No cambia el email con el que entra a su cuenta.</p>
                @endif

                <div class="flex flex-wrap justify-end gap-3 border-t border-slate-200 pt-6">
                    <x-ui.button :href="route('admin.personas.show', $persona)" variant="outline">Cancelar</x-ui.button>
                    <x-ui.button type="submit">Guardar cambios</x-ui.button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
