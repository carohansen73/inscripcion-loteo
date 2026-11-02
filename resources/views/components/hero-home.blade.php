{{-- Hero de la home del alumno: contenido sobre el marco x-ui.hero. --}}
<x-ui.hero :marquee="['BECA DE TRANSPORTE', 'SEGUIMIENTO ACADÉMICO', 'INSCRIPCIÓN HASTA 31/03', 'BECA DE ESTUDIO']">
    <x-slot:illustration>
        <x-illustrations.students class="absolute right-10 top-0" />
    </x-slot:illustration>

    <x-slot:badge>
        <x-ui.badge outline>INSCRIPCIONES ABIERTAS 2026–2027</x-ui.badge>
    </x-slot:badge>

    <x-slot:title>
        Tu futuro <br>
        empieza <br>
        <span class="text-brand-light">acá.</span>
    </x-slot:title>

    <x-slot:description>
        Becas municipales para estudiantes de Tres Arroyos.
        Cobertura para estudio y transporte.
    </x-slot:description>

    <x-slot:actions>
        <x-ui.button size="lg" href="#tramites">Quiero mi beca →</x-ui.button>
        <x-ui.button size="lg" variant="outline">Ver requisitos</x-ui.button>
    </x-slot:actions>
</x-ui.hero>
