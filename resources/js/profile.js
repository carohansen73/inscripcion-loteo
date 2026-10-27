/* ---------------------------------------------------------------------------------------------
    ---------------- Logica de guardar/cargar perfil, llenar formulario (Padre)  ---------------
    --------------------------------------------------------------------------------------------- */

import { getCsrfToken, goToStep, showErrors, showSuccessInBtn, showNetworkError } from './utils';
import GLightbox from 'glightbox';
import 'glightbox/dist/css/glightbox.css';

/**
 * createProfileForm(config)
 *
 * config = {
 *   formId:      string,           // id del <form> en el blade
 *   getUrl:      string,           // GET para cargar datos existentes
 *   saveUrl:     string,           // POST para guardar
 *   fields:      string[],         // ids de los campos de texto/select/date
 *   fileFields:  string[]|null,    // ids de inputs file (opcional)
 *   onFillExtra: function|null,    // hook para lógica extra al llenar el form
 *   onDataExtra: function|null,    // hook para agregar campos extra al FormData
 * }
 */

export function createProfileForm(config) {

    // Recibo todo de los hijos
    const {
        formId,
        getUrl,
        saveUrl,
        fields,
        fileFields   = [],
        onFillExtra  = null,
        onDataExtra  = null,
    } = config;

    document.addEventListener('DOMContentLoaded', () => {

        const csrfToken = getCsrfToken();
        const form      = document.getElementById(formId);

        if (!form) return;

        // Lightbox para previews de documentos (si el blade los tiene)
        const lightbox = GLightbox({ selector: '[data-glightbox]' });

        /**
         * Carga inicial
         */
        loadProfile();
        form.addEventListener('submit', saveProfile);


        /**
         * GET: Obtener y cargar el perfil existente desde la API.
         * @returns {Promise<Perfil>} Datos del perfil del usuario.
         */
        async function loadProfile() {
            try {
                const response = await fetch(getUrl, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin',
                });

                if (!response.ok) throw new Error('Error HTTP: ' + response.status);

                const result = await response.json();

                // data = null cuando la persona todavía no cargó este perfil: el form queda vacío
                if (result?.data) {
                    fillForm(result.data);
                }

            } catch (error) {
                console.error('Error cargando perfil:', error);
                showNetworkError('Error cargando datos de perfil.');
            }
        }


        /**
         * POST: Guardar o actualizar el perfil de la persona
         * @param {*} e - Evento de envío del formulario (submit).
         * @returns {Promise<void>} No retorna valor, actualiza el estado local.
         */
        async function saveProfile(e) {
            e.preventDefault();

            // Hacer insert/update
            try {
                const response = await fetch(saveUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin',
                    body: buildFormData(),
                });

                const result = await response.json();

                //  Prosesar/mostrar respuesta erronea
                if (!response.ok) {
                    // console.log("Respuesta error: ", result);
                    if(response.status === 422  &&  result.errors) {
                        // Errores de validación Laravel
                        showErrors(result.errors)
                    } else {
                        // TODO: mostrar error genérico al usuario
                        console.log("Error inesperado: ", result.message);
                    }
                    return;
                }

                // Respuesta exitosa
                fillForm(result.data);
                showSuccessInBtn('Guardado', () => goToStep(CURRENT_STEP + 1));

            } catch (error) {
                // Error de red o fallo antes de recibir respuesta
                console.error('Error de red al guardar perfil:', error);
                showNetworkError();
            }
        }


        /**
         * Rellenar los campos del form con los datos del perfil.
         * @param {*} data  - Objeto con la información del perfil.
         */
        function fillForm(data) {
            let profileIdElem = document.getElementById('profile_id');
            if (profileIdElem) profileIdElem.value = data.id ?? '';

            // Campos de texto / select / date
            fields.forEach(field => {
                const el = document.getElementById(field);
                if (!el) return;

                // Los date vienen como ISO, necesitamos solo la fecha
                el.value = field === 'birthday' && data[field]
                    ? data[field].split('T')[0]
                    : (data[field] ?? '');
            });

            // Previews de archivos (frente/dorso DNI u otros)
            fileFields.forEach(fileField => {
                const urlKey  = `${fileField}_url`;
                const preview = document.getElementById(`${fileField}_preview`);
                const link    = document.getElementById(`${fileField}_preview_link`);
                const container_preview = document.getElementById(`${fileField}_preview_container`);

                if (data[urlKey]) {
                    if (preview) preview.src          = data[urlKey];
                    if (link)    link.href             = data[urlKey];
                    if (container_preview) container_preview.classList.remove('hidden');
                } else {
                    if (container_preview) container_preview.classList.add('hidden');
                }
            });

            // Recarga el lightbox para que tome los nuevos href
            if (fileFields.length) lightbox.reload();

            // Hook para lógica extra (selects especiales, checkboxes)
            if (onFillExtra) onFillExtra(data);
        }


        /**
         * Recopilar datos del formulario y construir FormData para el POST
         * @returns
         */
        function buildFormData() {
            const formData = new FormData();

            fields.forEach(campo => {
                let elem = document.getElementById(campo);
                if (elem) formData.append(campo, elem.value);
            });

            // Fotos del dni
            fileFields.forEach(fileField => {
                const el   = document.getElementById(fileField);
                const file = el?.files[0];
                if (file) formData.append(fileField, file);
            });

            // Hook para campos extra (ej: relationship en perfil de padre)
            if (onDataExtra) onDataExtra(formData);


            return formData;
        }




    });
}
