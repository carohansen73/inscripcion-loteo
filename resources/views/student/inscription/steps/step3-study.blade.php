<div class="text-center mb-2">
    <p class="text-gray-400">Paso {{ $currentStep }}</p>
    <h2 class="text-xl font-bold text-gray-800 mb-2">
        {{ $parentType === 'mother' ? 'Perfil de la madre / tutora' : 'Perfil del padre / tutor' }}
    </h2>
    <p class="text-gray-600">Complete la información del
        {{ $parentType === 'mother' ? 'progenitor/a o tutora' : 'progenitor o tutor' }}
    </p>
</div>

<form method="POST" id="parentProfileForm" enctype="multipart/form-data" class="w-full p-4">
    @csrf
    <input type="hidden" id="profile_id"    name="profile_id">
    <input type="hidden" id="parent_type"   name="parent_type" value="{{ $parentType }}">

    {{--  Toggle progenitor ausente  --}}
    <div class="mb-6 p-4 rounded-lg border border-gray-200 bg-gray-50">
        <label class="flex items-center gap-3 cursor-pointer">
            <input type="checkbox" id="is_absent" name="is_absent"
                   class="w-4 h-4 text-primary-600 border-gray-300 rounded focus:ring-primary-500">
            <span class="text-sm font-medium text-gray-700">
                Este progenitor está ausente
                <span class="text-gray-400 font-normal">(fallecido/a o sin contacto)</span>
            </span>
        </label>

        {{-- Motivo + certificado: visible solo si is_absent está marcado --}}
        <div id="absent_section" class="hidden mt-4 grid grid-cols-12 gap-4">
            <div class="col-span-12 sm:col-span-6">
                <label for="absence_reason" class="block mb-1.5 text-sm font-medium text-heading">
                    Motivo
                </label>
                <select id="absence_reason" name="absence_reason"
                        class="block w-full rounded-lg border border-gray-300 bg-white p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500">
                    <option value="">Seleccione un motivo</option>
                    <option value="deceased">Fallecido/a</option>
                    <option value="no_contact">Sin contacto</option>
                </select>
            </div>

            <div class="col-span-12">
                <label class="block mb-1.5 text-sm font-medium text-heading" for="absence_certificate">
                    Certificado
                    <span class="text-gray-400 font-normal">
                        (acta de defunción o declaración jurada de falta de contacto)
                    </span>
                </label>
                <input id="absence_certificate" name="absence_certificate" type="file"
                       accept=".jpg,.jpeg,.png,.webp,.pdf"
                       class="cursor-pointer rounded-lg bg-neutral-secondary-medium border border-gray-300
                              text-heading text-sm focus:border-primary-500 focus:ring-primary-500 block w-full">
            </div>
        </div>
    </div>

    {{-------- Formulario principal (oculto si está ausente) ------- --}}
    <div id="profile_section">
        <div class="my-6 grid grid-cols-12 gap-4">

            {{-- Datos personales --}}
            <div class="col-span-12 sm:col-span-6">
                <label for="name" class="block mb-1.5 text-sm font-medium text-heading">Nombre</label>
                <input type="text" id="name" name="name"
                       class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm
                              text-gray-900 focus:border-primary-500 focus:ring-primary-500" required />
            </div>

            <div class="col-span-12 sm:col-span-6">
                <label for="lastname" class="block mb-1.5 text-sm font-medium text-heading">Apellido</label>
                <input type="text" id="lastname" name="lastname"
                       class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm
                              text-gray-900 focus:border-primary-500 focus:ring-primary-500" required />
            </div>

            <div class="col-span-12 sm:col-span-6">
                <label for="dni" class="block mb-1.5 text-sm font-medium text-heading">DNI</label>
                <input type="number" id="dni" name="dni"
                       class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm
                              text-gray-900 focus:border-primary-500 focus:ring-primary-500"
                       placeholder="27311111" required />
            </div>

            <div class="col-span-12 sm:col-span-6">
                <label for="cuil" class="block mb-1.5 text-sm font-medium text-heading">CUIL</label>
                <input type="number" id="cuil" name="cuil"
                       class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm
                              text-gray-900 focus:border-primary-500 focus:ring-primary-500"
                       placeholder="27273111110" required />
            </div>

            <div class="col-span-12 sm:col-span-6">
                <label for="phone" class="block mb-1.5 text-sm font-medium text-heading">Teléfono</label>
                <input type="text" id="phone" name="phone"
                       class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm
                              text-gray-900 focus:border-primary-500 focus:ring-primary-500"
                       placeholder="2983555555" />
            </div>

            <div class="col-span-12 sm:col-span-6">
                <label for="birthday" class="block mb-1.5 text-sm font-medium text-heading">
                    Fecha de nacimiento
                </label>
                <input type="date" id="birthday" name="birthday"
                       class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm
                              text-gray-900 focus:border-primary-500 focus:ring-primary-500" />
            </div>

            <div class="col-span-12 sm:col-span-6">
                <label for="marital_state" class="block mb-1.5 text-sm font-medium text-heading">
                    Estado civil
                </label>
                <select id="marital_state" name="marital_state"
                        class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm
                               text-gray-900 focus:border-primary-500 focus:ring-primary-500">
                    <option value="">Seleccione</option>
                    <option value="Casado">Casado/a</option>
                    <option value="Soltero">Soltero/a</option>
                    <option value="Viudo">Viudo/a</option>
                    <option value="Concubinato">Concubinato</option>
                </select>
            </div>

            <div class="col-span-12 sm:col-span-6">
                <label for="occupation" class="block mb-1.5 text-sm font-medium text-heading">
                    Ocupación
                </label>
                <input type="text" id="occupation" name="occupation"
                       class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm
                              text-gray-900 focus:border-primary-500 focus:ring-primary-500"
                       placeholder="Docente" />
            </div>

            <div class="col-span-12 sm:col-span-6">
                <label for="income" class="block mb-1.5 text-sm font-medium text-heading">
                    Ingresos mensuales
                </label>
                <input type="text" id="income" name="income"
                       class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm
                              text-gray-900 focus:border-primary-500 focus:ring-primary-500"
                       placeholder="800000" />
            </div>

            {{-- Dirección --}}
            <div class="col-span-12">
                <p class="text-sm font-medium text-heading mb-2">Domicilio</p>
            </div>

            <div class="col-span-12 sm:col-span-4">
                <label for="street" class="block mb-1.5 text-sm font-medium text-heading">Calle</label>
                <input type="text" id="street" name="street"
                       class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm
                              text-gray-900 focus:border-primary-500 focus:ring-primary-500" />
            </div>

            <div class="col-span-12 sm:col-span-4">
                <label for="number" class="block mb-1.5 text-sm font-medium text-heading">Número</label>
                <input type="number" id="number" name="number"
                       class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm
                              text-gray-900 focus:border-primary-500 focus:ring-primary-500" />
            </div>

            <div class="col-span-6 sm:col-span-2">
                <label for="floor" class="block mb-1.5 text-sm font-medium text-heading">Piso</label>
                <input type="text" id="floor" name="floor"
                       class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm
                              text-gray-900 focus:border-primary-500 focus:ring-primary-500" />
            </div>

            <div class="col-span-6 sm:col-span-2">
                <label for="apartment" class="block mb-1.5 text-sm font-medium text-heading">Dpto</label>
                <input type="text" id="apartment" name="apartment"
                       class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm
                              text-gray-900 focus:border-primary-500 focus:ring-primary-500" />
            </div>

            <div class="col-span-12 sm:col-span-6">
                <label for="city" class="block mb-1.5 text-sm font-medium text-heading">Ciudad</label>
                <input type="text" id="city" name="city"
                       class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm
                              text-gray-900 focus:border-primary-500 focus:ring-primary-500" />
            </div>

            <div class="col-span-12 sm:col-span-6">
                <label for="postcode" class="block mb-1.5 text-sm font-medium text-heading">
                    Código postal
                </label>
                <input type="text" id="postcode" name="postcode"
                       class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm
                              text-gray-900 focus:border-primary-500 focus:ring-primary-500" />
            </div>

            {{-- Archivos de ingresos (inscription_files, requeridos por required_files) --}}
            {{-- @foreach($requiredFiles as $requiredFile)
            <div class="col-span-12">
                <label class="block mb-1.5 text-sm font-medium text-heading"
                       for="file_{{ $requiredFile->file_type_id }}">
                    {{ $requiredFile->fileType->label }}
                    @if($requiredFile->is_required)
                        <span class="text-red-500">*</span>
                    @endif
                </label>
                <input id="file_{{ $requiredFile->file_type_id }}"
                       name="inscription_files[{{ $requiredFile->file_type_id }}]"
                       type="file"
                       accept=".jpg,.jpeg,.png,.webp,.pdf"
                       @if($requiredFile->is_required) required @endif
                       class="cursor-pointer rounded-lg bg-neutral-secondary-medium border border-gray-300
                              text-heading text-sm focus:border-primary-500 focus:ring-primary-500 block w-full">
            </div>
            @endforeach --}}

        </div>
    </div>

    <div class="flex items-center justify-end mt-4">
        <button type="submit"
                class="text-white bg-brand box-border border border-transparent hover:bg-brand-strong
                       focus:ring-4 focus:ring-brand-medium shadow-2xs font-medium leading-5 rounded-base
                       text-sm px-4 py-2.5 focus:outline-hidden">
            Siguiente
        </button>
    </div>
</form>

<script>
    const PARENT_TYPE = "{{ $parentType }}";
</script>
@vite(['resources/js/parentProfileEstudio.js'])
