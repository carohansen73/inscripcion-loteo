{{-- "Mi panel": la home del alumno con sesión. La versión sin sesión es student/home. --}}
<x-app-layout>
    <x-ui.section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <p class="text-sm font-medium text-brand">Mi panel</p>
        <h1 class="mt-1 text-3xl font-bold text-slate-800">Hola, {{ auth()->user()->display_name }}</h1>
        <p class="mt-2 text-slate-600">{{ $headline }}</p>
    </x-ui.section>

    @if (session('status') || session('error'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <p role="status" @class([
                'rounded-xl px-4 py-3 text-sm',
                'bg-indigo-50 text-indigo-700' => session('status'),
                'bg-red-50 text-red-700' => session('error'),
            ])>{{ session('status') ?? session('error') }}</p>
        </div>
    @endif

    <x-scholarship-cards :cards="$cards" />

    {{-- Contacto (reutilizable en otras vistas) --}}
    <x-contact-form />
</x-app-layout>
