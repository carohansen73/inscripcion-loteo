{{--
    Pie del sitio: arriba una franja blanca con los logos oficiales y abajo la barra oscura con el logo del sitio y los enlaces.
    Dónde tocar:
      - Los logos oficiales: public/img/footer-municipalidad.png y public/img/footer-concejo.png (los PNG originales recortados, sin el margen blanco).
        Si se cambian por otros, el alto de cada uno se ajusta con la clase `h-*` de su <img> acá.
      - La leyenda de abajo de los logos y los tres botones de redes (Facebook, Instagram y sitio del Concejo, con sus enlaces): acá.
--}}
<!-- ── FOOTER ── -->
<footer>
    <!-- Logos oficiales -->
    <div class="bg-white border-t border-gray-100 px-5 md:px-16 py-8">
        <div class="max-w-5xl mx-auto flex flex-col items-center gap-5">
            <div class="flex flex-wrap items-center justify-center gap-x-14 gap-y-6">
                <img src="{{ asset('img/footer-municipalidad.png') }}" alt="Municipalidad de Tres Arroyos" width="864" height="216" class="h-11 w-auto sm:h-14" loading="lazy">
                <img src="{{ asset('img/footer-concejo.png') }}" alt="Honorable Concejo Deliberante de Tres Arroyos" width="873" height="296" class="h-16 w-auto sm:h-20" loading="lazy">
            </div>
            <p class="text-xs text-gray-500 text-center">
                Programa de becas de la Municipalidad de Tres Arroyos. Las solicitudes las evalúa la Comisión de Becas del Honorable Concejo Deliberante.
            </p>
        </div>
    </div>

    <!-- Barra oscura -->
    <div class="bg-neutral-950 border-t border-neutral-900 px-5 md:px-16 py-5">
        <div class="max-w-5xl mx-auto flex flex-wrap items-center justify-between gap-4">

            <!-- Logo -->
            <a href="{{ route('home') }}" class="no-underline">
                <x-brand-logo oscuro />
            </a>

            <!-- Links -->
            <nav class="flex gap-5">
                <a href="#" class="text-xs text-neutral-500 hover:text-neutral-200 transition-colors">Privacidad</a>
                <a href="#" class="text-xs text-neutral-500 hover:text-neutral-200 transition-colors">Términos</a>
                <a href="#" class="text-xs text-neutral-500 hover:text-neutral-200 transition-colors">Accesibilidad</a>
            </nav>

            <!-- Social -->
            <div class="flex gap-2">
                <!-- Facebook de la Municipalidad -->
                <a href="https://www.facebook.com/municipalidaddetresarroyos/" target="_blank" rel="noopener noreferrer" aria-label="Facebook de la Municipalidad de Tres Arroyos" class="w-8 h-8 rounded-lg bg-neutral-900 border border-neutral-800 flex items-center justify-center hover:border-indigo-600 transition-colors">
                    <svg class="w-3.5 h-3.5 text-neutral-400" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                    </svg>
                </a>
                <!-- Instagram de la Municipalidad -->
                <a href="https://www.instagram.com/municipalidadtresarroyos/" target="_blank" rel="noopener noreferrer" aria-label="Instagram de la Municipalidad de Tres Arroyos" class="w-8 h-8 rounded-lg bg-neutral-900 border border-neutral-800 flex items-center justify-center hover:border-indigo-600 transition-colors">
                    <svg class="w-3.5 h-3.5 text-neutral-400" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 0 0 0-12.324zM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm6.406-11.845a1.44 1.44 0 1 0 0 2.881 1.44 1.44 0 0 0 0-2.881z"/>
                    </svg>
                </a>
                <!-- Sitio web del Honorable Concejo Deliberante -->
                <a href="https://hcd.tresarroyos.gov.ar/" target="_blank" rel="noopener noreferrer" aria-label="Sitio web del Honorable Concejo Deliberante de Tres Arroyos" class="w-8 h-8 rounded-lg bg-neutral-900 border border-neutral-800 flex items-center justify-center hover:border-indigo-600 transition-colors">
                    <svg class="w-3.5 h-3.5 text-neutral-400" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418"/>
                    </svg>
                </a>
            </div>
        </div>
    </div>
</footer>
