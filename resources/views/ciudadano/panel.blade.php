<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Mi inscripción</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-5 sm:px-6 lg:px-8">
            <div class="p-6 bg-white shadow-sm rounded-lg text-gray-700">
                <p class="mb-4">Completá tu inscripción paso a paso.</p>
                <x-ui.button :href="route('inscripcion.paso', 'datos')">Comenzar inscripción →</x-ui.button>
            </div>
        </div>
    </div>
</x-app-layout>
