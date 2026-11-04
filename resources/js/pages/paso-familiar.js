/**
 * Paso de madre, padre o responsable: precarga lo ya cargado y lo guarda sin recargar la página.
 *
 * Habla con la API:  GET y PUT  /api/inscription/family/{madre|padre|responsable}   (ver routes/api.php)
 * La pantalla es resources/views/student/inscription/family.blade.php, que pasa las URLs por data-*.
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

const formulario = document.getElementById('family-form');

if (formulario) {
    iniciarFamiliar(formulario);
}

function iniciarFamiliar(formulario) {
    const urlApi = formulario.dataset.apiUrl;
    const urlSiguiente = formulario.dataset.urlSiguiente;
    const urlSalida = formulario.dataset.urlSalida;

    // Solo existen si la beca permite que madre/padre estén ausentes (Estudio).
    const selectorAusencia = formulario.elements.is_absent;
    const seccionAusencia = formulario.querySelector('[data-seccion-ausencia]');
    const seccionDatos = formulario.querySelector('[data-seccion-datos]');

    // Documentos de esta persona: se habilitan cuando sus datos están guardados.
    const documentos = iniciarDocumentos(formulario.querySelector('[data-documentos]'));

    activarConfirmaciones();
    cargarDatos();
    documentos.cargar();

    selectorAusencia?.addEventListener('change', mostrarSeccionQueCorresponde);

    // El botón "Guardar" es de tipo submit (así Enter dentro de un campo también guarda);
    // los demás botones (type="button") guardan al hacer clic.
    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();
        guardar('guardar-y-continuar');
    });

    formulario.querySelectorAll('[data-action]:not([type="submit"])').forEach((boton) => {
        boton.addEventListener('click', () => guardar(boton.dataset.action));
    });

    /** Si está ausente se pide solo el motivo; si no, todos sus datos. */
    function mostrarSeccionQueCorresponde() {
        const estaAusente = selectorAusencia?.value === '1';

        seccionDatos.hidden = estaAusente;

        if (seccionAusencia) {
            seccionAusencia.hidden = !estaAusente;
        }
    }

    /** Trae lo ya cargado y lo muestra en el formulario. */
    async function cargarDatos() {
        try {
            const { data } = await http.get(urlApi);

            fillForm(formulario, data);
            mostrarSeccionQueCorresponde();
            setFormEnabled(formulario, true);
        } catch (error) {
            showMessage(formulario, error.message, 'error');
        }
    }

    /**
     * Guarda los datos. `accion` es el `data-action` del botón apretado:
     *  - 'guardar-y-continuar': guarda y va al paso siguiente (data-url-siguiente).
     *  - 'guardar-y-salir': guarda y vuelve a Mi panel (data-url-salida).
     *  - 'guardar': guarda y se queda, para poder subir los documentos de esta persona.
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

        if (accion === 'guardar') {
            setBusy(formulario, false);
            showMessage(formulario, 'Datos guardados.', 'success');
            await documentos.cargar();

            return;
        }

        window.location.assign(accion === 'guardar-y-salir' ? urlSalida : urlSiguiente);
    }
}
