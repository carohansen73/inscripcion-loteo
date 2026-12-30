/**
 * Paso "Ingresos": carga y guarda con la API los ingresos de quien se inscribe.
 * HTML: ciudadano/inscripcion/ingresos.blade.php. Los controles están en el servidor (IngresosRequest).
 */
import { cargarDocumentos, subirDocumentos } from '../documentos';
import { http } from '../lib/http';
import { clearErrors, hideMessage, setBusy, setFormEnabled, showErrors, showMessage } from '../lib/form';
import { activarIngresos, agregarIngreso, erroresDeIngresos, leerIngresos } from '../lib/ingresos';

const formulario = document.querySelector('[data-paso-ingresos]');
const url = '/api/inscripcion/ingresos';

loadData();
formulario.addEventListener('submit', saveData);

activarIngresos(formulario);

/**
 * Hace un GET y arma un bloque por cada ingreso guardado (o uno vacío).
 *
 * GET /api/inscripcion/ingresos
 */
async function loadData() {
    setFormEnabled(formulario, false);
    setBusy(formulario, true);

    try {
        const { data } = await http.get(url);
        data.forEach((ingreso) => agregarIngreso(formulario, ingreso));

        if (!data.length) {
            agregarIngreso(formulario);
        }

        await cargarDocumentos(formulario);
        setFormEnabled(formulario, true);
        setBusy(formulario, false);
    } catch (error) {
        showMessage(formulario, error.message, 'error');
    }
}

/**
 * Envía la lista de ingresos y, si sale bien, pasa al paso siguiente.
 *
 * PUT /api/inscripcion/ingresos
 */
async function saveData(evento) {
    evento.preventDefault();
    clearErrors(formulario);
    hideMessage(formulario);
    setBusy(formulario, true);

    try {
        await http.put(url, { ingresos: leerIngresos(formulario) });
        await subirDocumentos(formulario);
        window.location.href = formulario.dataset.siguiente;
    } catch (error) {
        showMessage(formulario, error.errors?.ingresos?.[0] ?? error.message, 'error');
        showErrors(formulario, erroresDeIngresos(formulario, error.errors ?? {}));
        setBusy(formulario, false);
    }
}
