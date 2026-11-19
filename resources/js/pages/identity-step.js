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
import { activarConfirmaciones } from '../lib/confirmar.js';
import { iniciarDocumentos } from '../lib/documentos.js';

const form = document.getElementById('identity-form');

if (form) {
    initIdentityStep(form);
}

function initIdentityStep(form) {
    const apiUrl = form.dataset.apiUrl;
    const urlSiguiente = form.dataset.urlSiguiente;

    // Los hijos (solo Estudio) tienen su propia API: si la sección está en la página, se carga y se guarda junto con los datos.
    const seccionHijos = form.querySelector('[data-hijos]');
    const hijos = seccionHijos ? iniciarHijos(seccionHijos) : null;

    // Documentos de este paso: el DNI del alumno. Los de cada hijo no van acá: se eligen dentro de la tarjeta de cada hijo.
    const documentos = iniciarDocumentos(form.querySelector('[data-documentos]'), { ignorarSujetos: ['hijo'] });

    activarConfirmaciones();
    loadData();
    documentos.cargar();

    // El botón es de tipo submit: así Enter dentro de un campo también guarda.
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        save();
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
     * Guarda los datos del paso, después sube los archivos elegidos y, si todo salió bien,
     * va al paso siguiente (data-url-siguiente).
     */
    async function save() {
        clearErrors(form);
        hideMessage(form);

        const values = readForm(form);

        // Para saber qué documentos aparecen recién después de guardar.
        const clavesAntes = documentos.claves();

        setBusy(form, true);

        let veredictoHijos = { continuar: true };

        try {
            await http.put(apiUrl, values);

            if (hijos) {
                veredictoHijos = await hijos.guardarHijos();
            }
        } catch (error) {
            setBusy(form, false);

            if (error.isValidationError?.()) {
                showErrors(form, error.errors);
            }

            showMessage(form, error.message, 'error');

            return;
        }

        const veredictoAlumno = await documentos.despuesDeGuardar(clavesAntes);

        // Si algo de los hijos no salió bien, se avisa eso primero.
        const veredicto = veredictoHijos.continuar ? veredictoAlumno : veredictoHijos;

        if (!veredicto.continuar) {
            setBusy(form, false);
            showMessage(form, veredicto.mensaje, veredicto.tono);

            return;
        }

        window.location.assign(urlSiguiente);
    }
}
