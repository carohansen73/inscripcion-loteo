/**
 * Paso "Extra" de la inscripción (Estudio): precarga vivienda, vehículo, ocupación e ingresos y los
 * guarda sin recargar la página.
 *
 * Habla con la API:  GET y PUT  /api/inscription/extra   (ver routes/api.php)
 * La pantalla es resources/views/student/inscription/extra.blade.php, que pasa las URLs por data-*.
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
import { activarConfirmaciones } from '../lib/confirmar.js';
import { iniciarDocumentos } from '../lib/documentos.js';

const formulario = document.getElementById('extra-form');

if (formulario) {
    iniciarExtra(formulario);
}

function iniciarExtra(formulario) {
    const urlApi = formulario.dataset.apiUrl;
    const urlSiguiente = formulario.dataset.urlSiguiente;

    const documentos = iniciarDocumentos(formulario.querySelector('[data-documentos]'));

    activarConfirmaciones();
    cargarDatos();
    documentos.cargar();

    // El botón es de tipo submit: así Enter dentro de un campo también guarda.
    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();
        guardar();
    });


    /** Trae lo ya cargado y lo muestra en el formulario. */
    async function cargarDatos() {
        try {
            const { data } = await http.get(urlApi);

            fillForm(formulario, data);
            setFormEnabled(formulario, true);
        } catch (error) {
            showMessage(formulario, error.message, 'error');
        }
    }

    /**
     * Guarda los datos del paso, después sube los archivos elegidos y, si todo salió bien,
     * va al paso siguiente (data-url-siguiente).
     */
    async function guardar() {
        clearErrors(formulario);
        hideMessage(formulario);

        // Para saber qué documentos aparecen recién después de guardar.
        const clavesAntes = documentos.claves();

        setBusy(formulario, true);

        try {
            await http.put(urlApi, readForm(formulario));
        } catch (error) {
            setBusy(formulario, false);

            if (error.isValidationError?.()) {
                showErrors(formulario, error.errors);
            }

            showMessage(formulario, error.message, 'error');

            return;
        }

        const veredicto = await documentos.despuesDeGuardar(clavesAntes);

        if (!veredicto.continuar) {
            setBusy(formulario, false);
            showMessage(formulario, veredicto.mensaje, veredicto.tono);

            return;
        }

        window.location.assign(urlSiguiente);
    }
}
