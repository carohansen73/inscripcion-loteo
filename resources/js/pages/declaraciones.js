/**
 * Paso "Declaraciones": muestra las declaraciones subidas y, al continuar, sube las nuevas.
 * HTML: ciudadano/inscripcion/declaraciones.blade.php. Los controles están en el servidor (DocumentoController).
 */
import { cargarDocumentos, subirDocumentos } from '../documentos';
import { hideMessage, setBusy, showMessage } from '../lib/form';

const formulario = document.querySelector('[data-paso-declaraciones]');

loadData();
formulario.addEventListener('submit', saveData);

async function loadData() {
    setBusy(formulario, true);

    try {
        await cargarDocumentos(formulario);
        setBusy(formulario, false);
    } catch (error) {
        showMessage(formulario, error.message, 'error');
    }
}

async function saveData(evento) {
    evento.preventDefault();
    hideMessage(formulario);
    setBusy(formulario, true);

    try {
        await subirDocumentos(formulario);
        window.location.href = formulario.dataset.siguiente;
    } catch (error) {
        showMessage(formulario, error.message, 'error');
        setBusy(formulario, false);
    }
}
