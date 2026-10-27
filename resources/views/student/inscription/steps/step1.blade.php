{{-- Titulo del paso --}}
<div class="text-center mb-2">
    <p class="text-gray-400">Paso 1</p>
    <h2 class="text-xl font-bold text-gray-800 mb-2">Mi perfil de estudiante</h2>
    <p class="text-gray-600">Complete la informacion para crear su perfil de estudiante</p>
</div>

<form method="POST" id="studentProfileForm" enctype="multipart/form-data" class = "w-full p-4 {{-- dark:border-gray-700 dark:bg-gray-800--}}">
    @csrf
    <input type="hidden" id="profile_id" name="profile_id">

    <div class="my-6 grid grid-cols-12 gap-4">

        {{-- aGREGO NOMBRE APELLIDO Y DNI AL PERFIL! --}}
        <div class="col-span-12 sm:col-span-6">
            <label for="name" class="block mb-1.5 text-sm font-medium text-heading">Nombre</label>
            <input type="text" id="name" class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 " required />
        </div>
        <div class="col-span-12 sm:col-span-6">
            <label for="lastname" class="block mb-1.5 text-sm font-medium text-heading">Apellido</label>
            <input type="text" id="lastname" class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 " required />
        </div>

        <div class="col-span-12 sm:col-span-6">
            <label for="cuil" class="block mb-1.5 text-sm font-medium text-heading">cuil</label>
            <input type="number" id="cuil" class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 " placeholder="27311111110" required />
        </div>

        <div class="col-span-12 sm:col-span-6">
            <label for="birthday" class="block mb-1.5 text-sm font-medium text-heading">Fecha de nacimiento</label>
            <input type="date" id="birthday" class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500" required />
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
            <label for="income" class="block mb-1.5 text-sm font-medium text-heading">Ingresos mensuales</label>
            <input type="text" id="income" class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 " placeholder="800000" required />
        </div>

        {{-- Dirección --}}
        <div class="col-span-12">
            <p class="text-sm font-medium text-heading mb-2">Domicilio</p>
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

        {{-- Fotos del dni --}}
        <div class="col-span-12 sm:col-span-6 hidden" id="front_preview_container">
            <a href="#" id="front_preview_link" data-glightbox="title: Frente DNI">
                <img id="front_preview" class="w-full h-48 object-cover rounded-lg cursor-zoom-in hover:opacity-90 transition-opacity">
            </a>
        </div>

        <div class="col-span-12 sm:col-span-6 hidden" id="back_preview_container">
            <a href="#" id="back_preview_link" data-glightbox="title: Dorso DNI">
                <img id="back_preview" class="w-full h-48 object-cover rounded-lg cursor-zoom-in hover:opacity-90 transition-opacity">
            </a>
        </div>
    </div>

    <div class="flex items-center justify-end mt-4">
        <button type="submit" class="text-white bg-brand box-border border border-transparent hover:bg-brand-strong focus:ring-4 focus:ring-brand-medium shadow-2xs font-medium leading-5 rounded-base text-sm px-4 py-2.5 focus:outline-hidden">
            Siguiente
        </button>
    </div>
</form>

{{-- studentProfile.js importa profile.js: no se registra como entry aparte --}}
@vite(['resources/js/studentProfile.js'])
