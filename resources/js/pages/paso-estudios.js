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
    const urlSalida = formulario.dataset.urlSalida;

    const selectorInstitucion = formulario.elements.institution_id;
    const campoOtra = formulario.querySelector('[data-campo-otra]');

    const documentos = iniciarDocumentos(formulario.querySelector('[data-documentos]'));

    activarConfirmaciones();
    cargarDatos();
    documentos.cargar();

    // Si elige "Otra", aparece el campo para escribir el nombre.
    selectorInstitucion.addEventListener('change', mostrarCampoOtra);

    // El botón "Guardar y continuar" es de tipo submit (así Enter dentro de un campo también guarda);
    // los demás botones (type="button") guardan al hacer clic.
    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();
        guardar('guardar-y-continuar');
    });

    formulario.querySelectorAll('[data-action]:not([type="submit"])').forEach((boton) => {
        boton.addEventListener('click', () => guardar(boton.dataset.action));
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
     * Guarda los datos. `accion` es el `data-action` del botón apretado:
     *  - 'guardar-y-continuar': guarda y va al paso siguiente (data-url-siguiente).
     *  - 'guardar-y-salir': guarda y vuelve a Mi panel (data-url-salida).
     */
    async function guardar(accion) {
        clearErrors(formulario);
        hideMessage(formulario);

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

        window.location.assign(accion === 'guardar-y-salir' ? urlSalida : urlSiguiente);
    }
}
