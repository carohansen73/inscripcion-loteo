/* ---------------------------------------------------------------------------------------------
    -------------------------------------------- PASO 1 --------------------------------------------
    --------------------------------------------------------------------------------------------- */

import { getCsrfToken, goToStep, showErrors, openSuccessModal, showSuccessInBtn, showNetworkError } from './utils';

import GLightbox from 'glightbox';
import 'glightbox/dist/css/glightbox.css';

document.addEventListener('DOMContentLoaded', () => {

    const csrfToken = getCsrfToken();
    // console.log(document.cookie);
    // Inicia la instancia una vez de Glohtbox para ampliar fotos dle dni
    const lightbox = GLightbox({ selector: '[data-glightbox]' });

    // Eventos
    const formStep1 = document.getElementById('studentProfileForm');
    if (formStep1) {
        //  Cargar datos de perfil al entrar al paso 1
        getProfile();
        formStep1.addEventListener('submit', guardarPerfil);

    }

    // GET: Obtener datos de  perfil desde API
    async function getProfile() {
        try {
            const response = await fetch(`/api/inscriptions/${INSCRIPTION_ID}/student-profile`, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error('Error HTTP: ' + response.status);
            }

            const result = await response.json();

            if (result) {
                console.log(result.data);
                fillForm(result.data);
            }

        } catch (error) {
            console.error('Error cargando perfil:', error);
            showNetworkError('Error cargando datos de perfil.');
        }
    }


    // PosT: Guardar/ actualizar perfil (Paso 1)
    async function guardarPerfil(e) {
        e.preventDefault();

        // para put obtengo id del usuario
        const profileId = document.getElementById('profile_id').value;
        let url = `/api/inscriptions/${INSCRIPTION_ID}/student-profile`;

        // si tngo id es update, sino store
        // if (id) {
        //     url = `/student-profile/${id}`;
        //     method = 'POST';
        //     data.append('_method', 'PUT');
        //     //Hago post y cambio a put xq sino no lo acepta laravel
        // }

        // Hacer insert/update
        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                credentials: 'same-origin',
                body: getFormData(),
            });

            const result = await response.json();

            //  Prosesar/mostrar respuesta erronea
            if (!response.ok) {
                console.log("Respuesta error: ", result);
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
            // openSuccessModal( profileId  ? 'Perfil actualizado correctamente' : 'Perfil guardado correctamente');
            // console.log(' Guardado OK', result);
            // goToStep(CURRENT_STEP + 1);

            showSuccessInBtn('Guardado', () => goToStep(CURRENT_STEP + 1));

        } catch (error) {
            // Error de red o fallo antes de recibir respuesta
            console.error('Error de red al guardar perfil:', error);
            showNetworkError();
        }
    }


    // Llenar el form con datos existentes
    function fillForm(data) {
        document.getElementById('profile_id').value = data.id ?? '';
        document.getElementById('phone').value = data.phone ?? '';
        document.getElementById('birthday').value = data.birthday
            ? data.birthday.split('T')[0]
            : '';
        document.getElementById('marital_state').value = data.marital_state ?? '';
        document.getElementById('occupation').value = data.occupation ?? '';
        document.getElementById('income').value = data.income ?? '';
        document.getElementById('street').value = data.street ?? '';
        document.getElementById('number').value = data.number ?? '';
        document.getElementById('floor').value = data.floor ?? '';
        document.getElementById('apartment').value = data.apartment ?? '';
        document.getElementById('city').value = data.city ?? '';
        document.getElementById('postcode').value = data.postcode ?? '';
        document.getElementById('cuil').value = data.cuil ?? '';

        if (data.front_document_url) {
            document.getElementById('front_preview').src = data.front_document_url;
        }
        if (data.back_document_url) {
            document.getElementById('back_preview').src = data.back_document_url;
        }

        // Para ampliar fotos del dni:
        // Actualiza el href del link
        if (data.front_document_url) {
            document.getElementById('front_preview').src = data.front_document_url;
            document.getElementById('front_preview_link').href = data.front_document_url;
        }
        if (data.back_document_url) {
            document.getElementById('back_preview').src = data.back_document_url;
            document.getElementById('back_preview_link').href = data.back_document_url;
        }

        // Recarga el lightbox para que tome los nuevos href
        lightbox.reload();
    }

    // Recopilar datos del formulario
    function getFormData() {
        const formData = new FormData();

        const campos = [
            'birthday', 'phone', 'marital_state', 'occupation',
            'income', 'street', 'number', 'floor',
            'apartment', 'city', 'postcode', 'cuil',
        ];

        campos.forEach(campo => {
            formData.append(campo, document.getElementById(campo).value);
        });

        const frontFile = document.getElementById('front_document').files[0];
        if (frontFile) {
            formData.append('front_document', frontFile);
        }

        const backFile = document.getElementById('back_document').files[0];
        if (backFile) {
            formData.append('back_document', backFile);
        }

        return formData;
    }



    // TODO la tngo q correr a utils.js
    window.closeSuccessModal = function() {
        const modal = document.getElementById('successModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    };




})


