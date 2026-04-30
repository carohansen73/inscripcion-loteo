<div class="text-center mb-2">
    <p class="text-gray-400">Paso 2</p>
    <h2 class="text-xl font-bold text-gray-800 mb-2">Mis datos académicos</h2>
    <p class="text-gray-600">Complete la informacion con sus datos academicos actuales</p>
</div>

<form method="POST" id="academicForm" enctype="multipart/form-data" class = "w-full p-4 {{-- dark:border-gray-700 dark:bg-gray-800--}}">
    @csrf
    <div class="my-6 grid grid-cols-12 gap-4">

        <div class="col-span-12 sm:col-span-6">
            <label for="career" class="block mb-1.5 text-sm font-medium text-heading">Carrera *</label>
            <input type="text" id="career" class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 " required />
            <p id="error-career" class="text-red-500 text-sm mt-1"></p>
        </div>
        @if ($inscription->scholarship_id === 1)
            <div class="col-span-12 sm:col-span-6">
                <label for="career_year" class="block mb-1.5 text-sm font-medium text-heading">Año que vas a cursar *</label>
                <input type="number" id="career_year" placeholder="Ej: 2 (para segundo año)"  min="1" max="10" required
                    class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 "/>
                 <p class="text-xs text-gray-500 mt-1">
                    Ingresá el año de la carrera (no el año calendario).
                </p>
                <p id="error-career_year" class="text-red-500 text-sm mt-1"></p>
            </div>
        @endif
            <div class="col-span-12 sm:col-span-6">
                <label for="establishment" class="block mb-1.5 text-sm font-medium text-heading">Institución educativa *</label>
                <input type="text" id="establishment" placeholder="Ej: Universidad Nacional del Sur" required
                    class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 "/>
                <p id="error-establishment" class="text-red-500 text-sm mt-1"></p>
            </div>
         @if ($inscription->scholarship_id === 1)
            <div class="col-span-12 sm:col-span-6">
                <label for="establishment_city" class="block mb-1.5 text-sm font-medium text-heading">Ciudad donde estudiás *</label>
                <input type="text" id="establishment_city" placeholder="Ej: Bahía Blanca" class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 " required />
                <p id="error-establishment_city" class="text-red-500 text-sm mt-1"></p>
            </div>
         @endif

        @if ($inscription->scholarship_id === 1)
            <div class="col-span-12 sm:col-span-6">
                <label for="living_place" class="block mb-1.5 text-sm font-medium text-heading">Tipo de vivienda *</label>
                <select id="living_place"
                    class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500"
                    required>
                    <option value="">Seleccionar</option>
                    <option value="Alquila">Alquila</option>
                    <option value="Propia">Propia</option>
                </select>
                <p id="error-living_place" class="text-red-500 text-sm mt-1"></p>
            </div>
            <div class="col-span-12 sm:col-span-6">
                <label for="uwns_car" class="block mb-1.5 text-sm font-medium text-heading">¿Tenés vehiculo propio? *</label>
                <select id="owns_car"
                    class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500"
                    required>
                    <option value="">Seleccionar</option>
                    <option value="1">Sí</option>
                    <option value="0">No</option>
                </select>
                <p id="error-uwns_car" class="text-red-500 text-sm mt-1"></p>
            </div>
        @elseif ($inscription->scholarship_id === 2)
            <div class="col-span-12 sm:col-span-6">
                <label for="ticket_price" class="block mb-1.5 text-sm font-medium text-heading"> Costo del transporte *</label>
                <input type="number" id="ticket_price" class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 " required />
                <p class="text-xs text-gray-500 mt-1">
                    Indicá el costo aproximado por viaje.
                </p>
                <p id="error-ticket_price" class="text-red-500 text-sm mt-1"></p>
            </div>
        @endif

    </div>

    {{-- Archivos --}}
    <div id="contenedorDeArchivos">
        {{-- Los inputs se renderizan dinámicamente desde JS --}}
    </div>


    <div class="flex items-center justify-between mt-4">
        <button type="button" id="btnBack" class="text-white bg-brand box-border border border-transparent hover:bg-brand-strong focus:ring-4 focus:ring-brand-medium shadow-2xs font-medium leading-5 rounded-base text-sm px-4 py-2.5 focus:outline-hidden">
            Atrás
        </button>
        <button type="submit" class="text-white bg-brand box-border border border-transparent hover:bg-brand-strong focus:ring-4 focus:ring-brand-medium shadow-2xs font-medium leading-5 rounded-base text-sm px-4 py-2.5 focus:outline-hidden">
            Siguiente
        </button>
    </div>

</form>








 @vite(['resources/js/studentAcademic.js'])
