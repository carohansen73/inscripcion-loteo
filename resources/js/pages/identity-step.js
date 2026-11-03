/**
 * Paso "Identidad" de la inscripción: precarga los datos del alumno y los guarda sin recargar la página.
 *
 * Habla con la API:  GET y PUT  /api/inscription/identity   (ver routes/api.php)
 * La pantalla es resources/views/student/inscription/identity.blade.php, que pasa las URLs por data-*.
 */
import { http } from '../lib/http.js';
import {
    clearErrors,
    fillForm,
    hideMessage,
    readForm,
    setBusy,
    setFormEnabled,
    showErrors,
    showMessage,
} from '../lib/form.js';
import { iniciarHijos } from './paso-hijos.js';

const form = document.getElementById('identity-form');

if (form) {
    initIdentityStep(form);
}

function initIdentityStep(form) {
    const apiUrl = form.dataset.apiUrl;
    const exitUrl = form.dataset.exitUrl;

    // Los hijos (solo Estudio) tienen su propia API: si la sección está en la página, se carga y se guarda junto con los datos.
    const seccionHijos = form.querySelector('[data-hijos]');
    const hijos = seccionHijos ? iniciarHijos(seccionHijos) : null;

    loadData();

    // El botón "Guardar" es de tipo submit (así Enter dentro de un campo también guarda);
    // los demás botones (type="button") guardan al hacer clic.
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        save('save');
    });

    form.querySelectorAll('[data-action]:not([type="submit"])').forEach((button) => {
        button.addEventListener('click', () => save(button.dataset.action));
    });

    /** Trae los datos del servidor y los muestra en el formulario. */
    async function loadData() {
        try {
            const { data } = await http.get(apiUrl);

            fillForm(form, data);

            if (hijos) {
                await hijos.cargarHijos();
            }

            setFormEnabled(form, true);
        } catch (error) {
            showMessage(form, error.message, 'error');
        }
    }

    /**
     * Guarda los datos. `action` es el `data-action` del botón apretado:
     *  - 'save': se queda en la página y avisa que se guardó.
     *  - 'save-and-exit': guarda y vuelve a Mi panel.
     */
    async function save(action) {
        clearErrors(form);
        hideMessage(form);

        const values = readForm(form);

        setBusy(form, true);

        try {
            await http.put(apiUrl, values);

            if (hijos) {
                await hijos.guardarHijos();
            }
        } catch (error) {
            setBusy(form, false);

            if (error.isValidationError?.()) {
                showErrors(form, error.errors);
            }

            showMessage(form, error.message, 'error');

            return;
        }

        if (action === 'save-and-exit') {
            window.location.assign(exitUrl);

            return;
        }

        setBusy(form, false);
        showMessage(form, 'Tus datos se guardaron.', 'success');
    }
}
