<x-app-layout>
    <x-inscripcion.marco :paso="$paso">
        <p class="mt-2 text-slate-600">Los campos con <span class="text-brand">*</span> son obligatorios.</p>

        <form novalidate class="mt-8 space-y-8">
            {{-- DNI y email vienen del registro: se muestran precargados y bloqueados. --}}
            <x-inscripcion.persona :persona="auth()->user()->persona" :bloqueados="['dni', 'email']" />
            <x-inscripcion.documentos formatos=".jpg,.jpeg,.png,.pdf"
                :documentos="['dni_frente' => 'DNI (frente)', 'dni_dorso' => 'DNI (dorso)', 'residencia' => 'Constancia de residencia']" />
            <x-inscripcion.botones :paso="$paso" />
        </form>
    </x-inscripcion.marco>
</x-app-layout>
