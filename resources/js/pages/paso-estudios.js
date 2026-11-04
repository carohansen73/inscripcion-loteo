/**
 * Paso "Estudios" de la inscripción: precarga carrera, año, institución y ciudad, y los guarda
 * sin recargar la página.
 *
 * Habla con la API:  GET y PUT  /api/inscription/studies   (ver routes/api.php)
 * La pantalla es resources/views/student/inscription/studies.blade.php, que pasa las URLs por data-*.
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

// Mismo valor que App\Models\Institution::OTRA.
const OPCION_OTRA = 'otra';

const formulario = document.getElementById('studies-form');

if (formulario) {
    iniciarEstudios(formulario);
}

function iniciarEstudios(formulario) {
    const urlApi = formulario.dataset.apiUrl;
    const urlSiguiente = formulario.dataset.urlSiguiente;

    const selectorInstitucion = formulario.elements.institution_id;
    const campoOtra = formulario.querySelector('[data-campo-otra]');

    const documentos = iniciarDocumentos(formulario.querySelector('[data-documentos]'));

    activarConfirmaciones();
    cargarDatos();
    documentos.cargar();

    // Si elige "Otra", aparece el campo para escribir el nombre.
    selectorInstitucion.addEventListener('change', mostrarCampoOtra);

    // El botón es de tipo submit: así Enter dentro de un campo también guarda.
    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();
        guardar();
    });


    /** Muestra el campo del nombre solo cuando la institución elegida es "Otra". */
    function mostrarCampoOtra() {
        campoOtra.hidden = selectorInstitucion.value !== OPCION_OTRA;
    }

    /** Trae los datos del servidor y los muestra en el formulario. */
    async function cargarDatos() {
        try {
            const { data } = await http.get(urlApi);

            fillForm(formulario, data);
            mostrarCampoOtra();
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
