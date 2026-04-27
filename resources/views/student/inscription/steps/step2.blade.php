<section class="flex justify-center mt-10 mx-6">
    <div class="bg-white backdrop-blur-lg border border-gray-200 rounded-2xl p-6 shadow-xl w-full md:w-9/12">
        <div class="text-center mb-2">
            <p class="text-gray-400">Paso 2</p>
            <h2 class="text-xl font-bold text-gray-800 mb-2">Mis datos académicos</h2>
            <p class="text-gray-600">Complete la informacion con sus datos academicos actuales</p>
        </div>

        aca irian los inputs

        <button ></button>
        <button type="button" onclick="guardarPerfilAcademico()">Siguiente</button>

        <div class="flex items-center justify-between mt-4">
            <button type="button" onclick="goToStep({{ $currentStep - 1 }})" class="text-white bg-brand box-border border border-transparent hover:bg-brand-strong focus:ring-4 focus:ring-brand-medium shadow-2xs font-medium leading-5 rounded-base text-sm px-4 py-2.5 focus:outline-hidden">
                Atrás
            </button>
            <button type="submit" class="text-white bg-brand box-border border border-transparent hover:bg-brand-strong focus:ring-4 focus:ring-brand-medium shadow-2xs font-medium leading-5 rounded-base text-sm px-4 py-2.5 focus:outline-hidden">
                Siguiente
            </button>
        </div>
    </div>
</section>
 @vite(['resources/js/studentAcademic.js'])
