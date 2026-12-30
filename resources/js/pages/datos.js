/**
 * Paso "Tus datos": carga lo que ya está guardado y, al tocar "Continuar", lo guarda con la API.
 * HTML: ciudadano/inscripcion/datos.blade.php. Los controles están en el servidor (DatosRequest).
 */
import { cargarDocumentos, subirDocumentos } from '../documentos';
import { http } from '../lib/http';
import { clearErrors, fillForm, hideMessage, readForm, setBusy, setFormEnabled, showErrors, showMessage } from '../lib/form';

const formulario = document.querySelector('[data-datos]');
const url = '/api/inscripcion/datos';

loadData();
formulario.addEventListener('submit', saveData);

/**
 * GET /api/inscripcion/datos
 *
 * Hace un GET y completa los campos del form con los datos ya guardados.
 * Si sale bien vá al paso siguiente.
 * Si falla, muestra un mensaje de error y deja el formulario bloqueado para no pisar datos
 * con campos vacíos.
 *
 * Errores: 401 sin sesión · 404 sin datos personales.
 */
async function loadData() {
    setFormEnabled(formulario, false);
    setBusy(formulario, true);

    try {
        const { data } = await http.get(url);
        fillForm(formulario, data);
        await cargarDocumentos(formulario);
        setFormEnabled(formulario, true);
        setBusy(formulario, false);
    } catch (error) {
        // Si no se pudo cargar, el formulario queda bloqueado para no pisar datos con campos vacíos.
        showMessage(formulario, error.message, 'error');
    }
}

/**
 * PUT /api/inscripcion/datos
 *
 * Evita q la página se recargue, lee los datos del form y hace un PUT para guardarlos.
 *
 * Errores: 401 sin sesión · 409 cerrada o ya enviada · 419 página vencida · 422 datos inválidos.
 * @param {*} evento
 */
async function saveData(evento) {
    evento.preventDefault();
    clearErrors(formulario);
    hideMessage(formulario);
    setBusy(formulario, true);

    try {
        await http.put(url, readForm(formulario));
        await subirDocumentos(formulario);
        window.location.href = formulario.dataset.siguiente;
    } catch (error) {
        showMessage(formulario, error.message, 'error');
        showErrors(formulario, error.errors ?? {});
        setBusy(formulario, false);
    }
}
