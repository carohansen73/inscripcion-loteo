{{-- Home pública (sin sesión). Con sesión se va a "Mi inscripción". --}}
<x-app-layout>
    <x-hero-home />

    <x-ui.section tone="muted" id="requisitos">
        <x-ui.section-heading
            title="¿Cómo inscribirte?"
            subtitle="Revisá los requisitos, juntá la documentación y completá la inscripción paso a paso." />

        <div class="my-6 grid gap-4 px-5 sm:px-12 md:grid-cols-3">
            <x-info-card icono="check-circle" title="Requisitos">
                <ul class="list-disc pl-4 space-y-1">
                    <li>Tener entre {{ config('loteo.edad_minima') }} y {{ config('loteo.edad_maxima') }} años.</li>
                    <li>Cinco años de residencia en el distrito.</li>
                    <li>No tener inmuebles en la provincia ni planes de vivienda.</li>
                    <li>Demostrar ingresos suficientes.</li>
                    <li>Presentar un fiador.</li>
                </ul>
            </x-info-card>

            <x-info-card icono="document-plus" title="Documentación">
                <ul class="list-disc pl-4 space-y-1">
                    <li>DNI tuyo y de tu grupo familiar, si corresponde.</li>
                    <li>Constancia de residencia.</li>
                    <li>Comprobantes de ingresos.</li>
                    <li>Datos, DNI e ingresos del fiador.</li>
                    <li>Declaraciones juradas firmadas.</li>
                </ul>
            </x-info-card>

            <x-info-card icono="pencil-square" title="Pasos">
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Registrate y verificá tu email.</li>
                    <li>Completá la inscripción; podés hacerlo de a poco.</li>
                    <li>Enviala y recibí tu número de inscripción.</li>
                </ol>
                <p class="mt-3">También podés presentarla en papel en {{ config('loteo.datos_de_contacto.direccion') }}.</p>
            </x-info-card>
        </div>
    </x-ui.section>

    <x-contact-form />
</x-app-layout>
