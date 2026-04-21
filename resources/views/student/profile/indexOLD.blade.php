<x-app-student-layout>


    <x-slot name="header">
        <h2 class="text-xl font-semibold">Inscripcion beca ---</h2>
    </x-slot>

    <div id="step-1">
        <section class="flex justify-center mt-10 mx-6">
            <div class="bg-white backdrop-blur-lg border border-gray-200 rounded-2xl  shadow-xl w-full md:w-9/12">
                {{-- Header del card con pasos --}}
                <div class="mb-6 grid grid-cols-5 gap-4 bg-gray-200 rounded-t-2xl">
                    <div class="col-span-1 flex justify-center items-center py-4">
                        <div class="h-5 w-5 rounded-full bg-gray-300 flex items-center justify-center text-xs me-1"> 1 </div>
                        <div> Perfil </div>
                    </div>
                     <div class="col-span-1 flex justify-center items-center py-4">
                        <div class="h-5 w-5 rounded-full bg-gray-300 flex items-center justify-center text-xs me-1"> 2 </div>
                        <div> Académica </div>
                    </div>
                     <div class="col-span-1 flex justify-center items-center py-4">
                        <div class="h-5 w-5 rounded-full bg-gray-300 flex items-center justify-center text-xs me-1"> 3 </div>
                        <div> Madre </div>
                    </div>
                     <div class="col-span-1 flex justify-center items-center py-4">
                        <div class="h-5 w-5 rounded-full bg-gray-300 flex items-center justify-center text-xs me-1"> 4 </div>
                        <div> Padre </div>
                    </div>
                     <div class="col-span-1 flex justify-center items-center py-4">
                        <div class="h-5 w-5 rounded-full bg-gray-300 flex items-center justify-center text-xs me-1"> 5 </div>
                        <div> Adicional </div>
                    </div>


                </div>

                <div class="p-6">

                {{-- Titulo del paso --}}
                <div class="text-center mb-2">
                    <p class="text-gray-400">Paso 1</p>
                    <h2 class="text-xl font-bold text-gray-800 mb-2">Mi perfil de estudiante</h2>
                    <p class="text-gray-600">Complete la informacion para crear su perfil de estudiante</p>
                </div>

                <form method="POST" id="studentProfileForm" enctype="multipart/form-data" class = "w-full p-4 {{-- dark:border-gray-700 dark:bg-gray-800--}}">
                    @csrf
                    <input type="hidden" id="profile_id" name="profile_id">

                    <div class="mb-6 grid grid-cols-12 gap-4">
                        <div class="col-span-12 sm:col-span-6">
                            <label for="birthday" class="block mb-1.5 text-sm font-medium text-heading">Fecha de nacimiento</label>
                            <input type="date" id="birthday" class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500" required />
                        </div>

                        <div class="col-span-12 sm:col-span-6">
                            <label for="cuil" class="block mb-1.5 text-sm font-medium text-heading">cuil</label>
                            <input type="number" id="cuil" class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 " placeholder="27311111110" required />
                        </div>

                        <div class="col-span-12 sm:col-span-6">
                            <label for="phone" class="block mb-1.5 text-sm font-medium text-heading">Teléfono</label>
                            <input type="text" id="phone" class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 " placeholder="2983555555" required />
                        </div>

                        <div class="col-span-12 sm:col-span-6">
                            <label for="marital_state" class="block mb-1.5 text-sm font-medium text-heading">marital_state</label>
                            <select id="marital_state" class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 ">
                                <option selected>Choose a marital_state</option>
                                <option value="Casado">Casado</option>
                                <option value="Soltero">Soltero</option>
                                <option value="Viudo">Viudo</option>
                                <option value="Concubinato">Concubinato</option>
                            </select>
                        </div>

                        <div class="col-span-12 sm:col-span-6">
                            <label for="occupation" class="block mb-1.5 text-sm font-medium text-heading">occupation
                                <button data-tooltip-target="cvv-desc" data-tooltip-trigger="hover" class="text-gray-400 hover:text-gray-900 ">
                                <svg class="h-4 w-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24">
                                    <path fill-rule="evenodd" d="M2 12C2 6.477 6.477 2 12 2s10 4.477 10 10-4.477 10-10 10S2 17.523 2 12Zm9.408-5.5a1 1 0 1 0 0 2h.01a1 1 0 1 0 0-2h-.01ZM10 10a1 1 0 1 0 0 2h1v3h-1a1 1 0 1 0 0 2h4a1 1 0 1 0 0-2h-1v-4a1 1 0 0 0-1-1h-2Z" clip-rule="evenodd" />
                                </svg>
                                </button>
                                <div id="cvv-desc" role="tooltip" class="tooltip invisible absolute z-10 inline-block rounded-lg bg-gray-900 px-3 py-2 text-sm font-medium text-white opacity-0 shadow-sm transition-opacity duration-300 ">
                                    Debe ingresar su ocupación actual
                                    <div class="tooltip-arrow" data-popper-arrow></div>
                                </div>
                            </label>
                            <input type="text" id="occupation" class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 " placeholder="Docente" required />
                        </div>


                        <div class="col-span-12 sm:col-span-6">
                            <label for="income" class="block mb-1.5 text-sm font-medium text-heading">income</label>
                            <input type="text" id="income" class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 " placeholder="800000" required />
                        </div>

                        <div class="col-span-12 sm:col-span-4">
                            <label for="street" class="block mb-1.5 text-sm font-medium text-heading">street</label>
                            <input type="text" id="street" class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 " required />
                        </div>

                        <div class="col-span-12 sm:col-span-4">
                            <label for="number" class="block mb-1.5 text-sm font-medium text-heading">number</label>
                            <input type="number" id="number" class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 " required />
                        </div>

                        <div class="col-span-6 sm:col-span-2">
                            <label for="floor" class="block mb-1.5 text-sm font-medium text-heading">floor</label>
                            <input type="text" id="floor" class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 " />
                        </div>

                        <div class="col-span-6 sm:col-span-2">
                            <label for="apartment" class="block mb-1.5 text-sm font-medium text-heading">apartment</label>
                            <input type="text" id="apartment" class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 " />
                        </div>

                        <div class="col-span-12 sm:col-span-6">
                            <label for="city" class="block mb-1.5 text-sm font-medium text-heading">city</label>
                            <input type="text" id="city" class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 " required />
                        </div>

                        <div class="col-span-12 sm:col-span-6">
                            <label for="postcode" class="block mb-1.5 text-sm font-medium text-heading">postcode</label>
                            <input type="text" id="postcode" class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 " required />
                            <p id="error-postcode" class="text-red-500 text-sm mt-1"></p>
                        </div>

                        <div class="col-span-12">
                            <label class="block mb-1.5 text-sm font-medium text-heading" for="front_document">front_document</label>
                            <input id="front_document" type="file" accept=".jpg,.jpeg,.png,.webp,.jfif" class="cursor-pointer rounded-lg bg-neutral-secondary-medium border border border-gray-300 text-heading text-sm focus:border-primary-500 focus:ring-primary-500 block w-full placeholder:text-body">
                        </div>

                        <div class="col-span-12">
                            <label class="block mb-1.5 text-sm font-medium text-heading" for="back_document">back_document</label>
                            <input id="back_document"  type="file" accept=".jpg,.jpeg,.png,.webp,.jfif" class="cursor-pointer rounded-lg bg-neutral-secondary-medium border border border-gray-300 text-heading text-sm focus:border-primary-500 focus:ring-primary-500 block w-full placeholder:text-body">
                        </div>

                        {{-- Visualizar img de dni --}}
                        <div class="col-span-12 sm:col-span-6">
                            <div data-modal-target="dniImageModal" data-modal-toggle="dniImageModal" onclick="setImage(this)" class="w-full h-48 overflow-hidden rounded-lg cursor-pointer">
                                <img id="front_preview" class="w-full h-full object-cover">
                            </div>
                        </div>

                        <div class="col-span-12 sm:col-span-6">
                            <div data-modal-target="dniImageModal" data-modal-toggle="dniImageModal" onclick="setImage(this)" class="w-full h-48 overflow-hidden rounded-lg cursor-pointer">
                                <img id="back_preview" class="w-full h-full object-cover">
                            </div>
                        </div>

                        {{-- <div class="col-span-12 sm:col-span-6">
                            <div class="w-full h-48 overflow-hidden rounded-lg cursor-pointer" onclick="openImage(this)">
                                <img id="front_preview" class="w-full h-full object-cover">
                            </div>
                        </div>

                        <div class="col-span-12 sm:col-span-6">
                            <div class="w-full h-48 overflow-hidden rounded-lg cursor-pointer" onclick="openImage(this)">
                                <img id="back_preview" class="w-full h-full object-cover">
                            </div>
                        </div> --}}
                    </div>

                    <div class="flex items-center justify-end mt-4">
                        <button type="submit" class="text-white bg-brand box-border border border-transparent hover:bg-brand-strong focus:ring-4 focus:ring-brand-medium shadow-2xs font-medium leading-5 rounded-base text-sm px-4 py-2.5 focus:outline-hidden">
                            Siguiente
                        </button>
                    </div>
                </form>
            </div>
            </div>
        </section>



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
    </div>










    <div id="step-2" class="hidden">
        <section class="flex justify-center mt-10 mx-6">
            <div class="bg-white backdrop-blur-lg border border-gray-200 rounded-2xl p-6 shadow-xl w-full md:w-9/12">
                <div class="text-center mb-2">
                    <p class="text-gray-400">Paso 2</p>
                    <h2 class="text-xl font-bold text-gray-800 mb-2">Mis datos académicos</h2>
                    <p class="text-gray-600">Complete la informacion con sus datos academicos actuales</p>
                </div>

                aca irian los inputs

                <button type="button" onclick="prevStep()">Atrás</button>
                <button type="button" onclick="guardarPerfilAcademico()">Siguiente</button>
            </div>
        </section>
    </div>

<script>
    const INSCRIPTION_ID = {{ $inscription->id }};
</script>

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
