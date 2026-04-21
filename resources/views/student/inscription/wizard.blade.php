<x-app-student-layout>


    <x-slot name="header">
        <h2 class="text-xl font-semibold">Inscripcion beca {{$inscription->tipo->type ?? ''}}</h2>
    </x-slot>

    <section class="flex justify-center mt-10 mx-6">
        <div class="bg-white backdrop-blur-lg border border-gray-200 rounded-2xl  shadow-xl w-full md:w-9/12">


                    {{-- HEADER PASOS --}}
            <div class="mb-6 grid grid-cols-{{ $totalSteps }} gap-4 bg-gray-200 rounded-t-2xl">
                @for ($i = 1; $i <= $totalSteps; $i++)
                    <div class="flex justify-center items-center py-4">
                        <div class="
                            h-5 w-5 rounded-full flex items-center justify-center text-xs me-1
                            {{ $currentStep == $i ? 'bg-blue-500 text-white' : '' }}
                            {{ $currentStep > $i ? 'bg-green-500 text-white' : '' }}
                            {{ $currentStep < $i ? 'bg-gray-300' : '' }}
                        ">
                            {{ $i }}
                        </div>
                        <div>
                            {{ $stepTitles[$i] }}
                        </div>
                    </div>
                @endfor
            </div>

            <div class="p-6">

                @include($viewStep)


            </div>
        </div>
    </section>


<script>
    const INSCRIPTION_ID = {{ $inscription->id }};
     const CURRENT_STEP = {{ $currentStep }};
</script>





 {{-- MODAL PERFIL GURDADO --}}
            <div id="successModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50">
                <div class="bg-white rounded-2xl shadow-xl p-6 w-full max-w-md text-center">

                    <h2 class="text-xl font-bold mb-2 text-green-600">
                        ✔ Operación exitosa
                    </h2>

                    <p id="successMessage" class="text-gray-600 mb-4">
                        Perfil guardado correctamente
                    </p>

                    <button onclick="closeSuccessModal()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">
                        Aceptar
                    </button>
                </div>
            </div>

 {{-- MODAL VER FOTO DNI --}}
            <div id="dniImageModal" tabindex="-1" class="hidden overflow-y-auto overflow-x-hidden fixed bottom-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
                <div class="relative p-4 w-full max-w-lg max-h-full">
                    <div class="relative bg-neutral-primary-soft border border-default rounded-base shadow-sm p-4 md:p-6">
                            <button type="button" class="absolute top-3 end-2.5 text-body bg-transparent hover:bg-neutral-tertiary hover:text-heading rounded-base text-sm w-9 h-9 ms-auto inline-flex justify-center items-center" data-modal-hide="dniImageModal">
                                <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 17.94 6M18 18 6.06 6"/></svg>
                                <span class="sr-only">Close modal</span>
                            </button>
                        <div class="pt-5 md:pt-5 text-center">
                            <img id="modalImg" class="max-w-full max-h-[90%] rounded-lg">
                        </div>
                    </div>
                </div>
            </div>








{{-- @push('scripts')
    <script type="module" src="{{ Vite::asset('resources/js/studentProfile.js') }}"></script>
@endpush --}}
{{-- @push('scripts')
    @vite('resources/js/studentProfile.js')
@endpush --}}


   @vite(['resources/js/studentProfile.js'])


<script src="https://cdnjs.cloudflare.com/ajax/libs/flowbite/2.3.0/datepicker.min.js"></script>

</x-app-student-layout>



{{-- form con iconos en inputs
        <form class="max-w-sm mx-auto">
            <label for="input-group-1" class="block mb-1.5 text-sm font-medium text-heading">Your Email</label>
            <div class="relative">
                <div class="absolute inset-y-0 inset-s-0 flex items-center ps-3 pointer-events-none">
                <svg class="w-4 h-4 text-body" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-width="2" d="m3.5 5.5 7.893 6.036a1 1 0 0 0 1.214 0L20.5 5.5M4 19h16a1 1 0 0 0 1-1V6a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1Z"/></svg>
                </div>
                <input type="text" id="input-group-1" class="block w-full ps-9 pe-3 py-2.5 bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand shadow-2xs placeholder:text-body" placeholder="name@flowbite.com">
            </div>
        </form> --}}
