<x-app-student-layout>
    {{-- @push('scripts')
<script type="module" src="{{ Vite::asset('resources/js/filtros/filtrosDependencias.js') }}"></script>
<script type="module" src="{{ Vite::asset('resources/js/accionesDependencias.js') }}"></script>
@endpush --}}

    <x-slot name="header">
        <h2 class="text-xl font-semibold">Perfil del Estudiante</h2>
    </x-slot>

    <div class="p-6">


        <form method="POST" id="studentProfileForm" class="max-w-sm mx-auto">
            @csrf

            <input type="hidden" id="profile_id">

            <div class="mb-5">
                <label for="phone" class="block mb-2.5 text-sm font-medium text-heading">Teléfono</label>
                <input type="text" id="phone" class="bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand block w-full px-3 py-2.5 shadow-2xs placeholder:text-body" placeholder="name@flowbite.com" required />
            </div>

            <div class="mb-5">
                <label for="password" class="block mb-2.5 text-sm font-medium text-heading">Fecha de nacimiento</label>
                <input type="date" id="birthday" class="bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand block w-full px-3 py-2.5 shadow-2xs placeholder:text-body" placeholder="••••••••" required />
            </div>

            <div class="mb-5">
                <label for="marital_state" class="block mb-2.5 text-sm font-medium text-heading">marital_state</label>
                <select id="marital_state" class="block w-full px-3 py-2.5 bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand shadow-2xs placeholder:text-body">
                    <option selected>Choose a marital_state</option>
                    <option value="Casado">Casado</option>
                    <option value="Soltero">Soltero</option>
                    <option value="Viudo">Viudo</option>
                    <option value="Concubinato">Concubinato</option>
                </select>
            </div>

            <div class="mb-5">
                <label for="occupation" class="block mb-2.5 text-sm font-medium text-heading">occupation</label>
                <input type="text" id="occupation" class="bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand block w-full px-3 py-2.5 shadow-2xs placeholder:text-body" placeholder="••••••••" required />
            </div>

            <div class="mb-5">
                <label for="income" class="block mb-2.5 text-sm font-medium text-heading">income</label>
                <input type="text" id="income" class="bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand block w-full px-3 py-2.5 shadow-2xs placeholder:text-body" placeholder="name@flowbite.com" required />
            </div>

            <div class="mb-5">
                <label for="street" class="block mb-2.5 text-sm font-medium text-heading">street</label>
                <input type="text" id="street" class="bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand block w-full px-3 py-2.5 shadow-2xs placeholder:text-body" placeholder="••••••••" required />
            </div>

            <div class="mb-5">
                <label for="number" class="block mb-2.5 text-sm font-medium text-heading">number</label>
                <input type="number" id="number" class="bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand block w-full px-3 py-2.5 shadow-2xs placeholder:text-body" placeholder="name@flowbite.com" required />
            </div>

            <div class="mb-5">
                <label for="floor" class="block mb-2.5 text-sm font-medium text-heading">floor</label>
                <input type="text" id="floor" class="bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand block w-full px-3 py-2.5 shadow-2xs placeholder:text-body" placeholder="••••••••" required />
            </div>

            <div class="mb-5">
                <label for="apartment" class="block mb-2.5 text-sm font-medium text-heading">apartment</label>
                <input type="text" id="apartment" class="bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand block w-full px-3 py-2.5 shadow-2xs placeholder:text-body" placeholder="name@flowbite.com" required />
            </div>

            <div class="mb-5">
                <label for="city" class="block mb-2.5 text-sm font-medium text-heading">city</label>
                <input type="text" id="city" class="bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand block w-full px-3 py-2.5 shadow-2xs placeholder:text-body" placeholder="••••••••" required />
            </div>

                <div class="mb-5">
                <label for="postcode" class="block mb-2.5 text-sm font-medium text-heading">postcode</label>
                <input type="text" id="postcode" class="bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand block w-full px-3 py-2.5 shadow-2xs placeholder:text-body" placeholder="name@flowbite.com" required />
            </div>

            <div class="mb-5">
                <label for="cuil" class="block mb-2.5 text-sm font-medium text-heading">cuil</label>
                <input type="text" id="cuil" class="bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand block w-full px-3 py-2.5 shadow-2xs placeholder:text-body" placeholder="••••••••" required />
            </div>

            <div class="mb-5">
                <label class="block mb-2.5 text-sm font-medium text-heading" for="front_document">front_document</label>
                <input id="front_document" type="file" accept=".jpg,.jpeg,.png,.webp,.jfif" class="cursor-pointer bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand block w-full shadow-2xs placeholder:text-body">
            </div>

            <div class="mb-5">
                <label class="block mb-2.5 text-sm font-medium text-heading" for="back_document">back_document</label>
                <input id="back_document"  type="file" accept=".jpg,.jpeg,.png,.webp,.jfif" class="cursor-pointer bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand block w-full shadow-2xs placeholder:text-body">
            </div>


            <input class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full p-2.5" type="file">
            <input
class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full p-2.5"
/>

<input class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full p-2.5" type="text">

            <img id="front_preview" class="mb-3 w-40">
            <img id="back_preview" class="mb-3 w-40">




            <button type="submit" class="text-white bg-brand box-border border border-transparent hover:bg-brand-strong focus:ring-4 focus:ring-brand-medium shadow-2xs font-medium leading-5 rounded-base text-sm px-4 py-2.5 focus:outline-hidden">Guardar</button>
        </form>

    </div>
@push('scripts')
    @vite('resources/js/studentProfile.js')
@endpush


</x-app-student-layout>



{{-- form con iconos en inputs
        <form class="max-w-sm mx-auto">
            <label for="input-group-1" class="block mb-2.5 text-sm font-medium text-heading">Your Email</label>
            <div class="relative">
                <div class="absolute inset-y-0 inset-s-0 flex items-center ps-3 pointer-events-none">
                <svg class="w-4 h-4 text-body" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-width="2" d="m3.5 5.5 7.893 6.036a1 1 0 0 0 1.214 0L20.5 5.5M4 19h16a1 1 0 0 0 1-1V6a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1Z"/></svg>
                </div>
                <input type="text" id="input-group-1" class="block w-full ps-9 pe-3 py-2.5 bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand shadow-2xs placeholder:text-body" placeholder="name@flowbite.com">
            </div>
        </form> --}}
