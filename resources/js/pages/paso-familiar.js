/**
 * Paso de madre, padre o el de Transporte: precarga lo ya cargado y lo guarda sin recargar la página.
 *
 * Habla con la API:  GET y PUT  /api/inscription/family/{madre|padre|progenitor}   (ver routes/api.php)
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

    // Solo existen si la beca permite que madre/padre estén ausentes (Estudio).
    const selectorAusencia = formulario.elements.is_absent;
    const seccionAusencia = formulario.querySelector('[data-seccion-ausencia]');
    const seccionDatos = formulario.querySelector('[data-seccion-datos]');

    // Solo existe en Transporte: el alumno elige a su madre o a su padre.
    const selectorVinculo = formulario.elements.relationship;

    // Documentos de esta persona: se habilitan cuando sus datos están guardados.
    const documentos = iniciarDocumentos(formulario.querySelector('[data-documentos]'));

    activarConfirmaciones();
    cargarDatos();
    documentos.cargar();

    // Al elegir "No, no la puedo cargar" (o volver a "Sí") cambia todo el pedido en el acto: los datos y los documentos.
    selectorAusencia?.addEventListener('change', () => {
        mostrarSeccionQueCorresponde();
        documentos.cargar({ ausente: selectorAusencia.value === '1' });
    });

    // Al elegir a la madre o al padre se traen sus datos (los que ya cargó, por ejemplo en Estudio) o el formulario vacío.
    selectorVinculo?.addEventListener('change', async () => {
        const vinculo = selectorVinculo.value;

        if (vinculo === '') {
            return;
        }

        clearErrors(formulario);

        try {
            const { data } = await http.get(`${urlApi}?relationship=${encodeURIComponent(vinculo)}`);

            fillForm(formulario, data);
        } catch (error) {
            showMessage(formulario, error.message, 'error');
        }
    });

    // El botón es de tipo submit: así Enter dentro de un campo también guarda.
    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();
        guardar();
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
