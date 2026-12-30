/**
 * Paso "Fiador": carga y guarda con la API sus datos y sus ingresos.
 * HTML: ciudadano/inscripcion/fiador.blade.php. Los controles están en el servidor (FiadorRequest).
 */
import { cargarDocumentos, subirDocumentos } from '../documentos';
import { http } from '../lib/http';
import { clearErrors, fillForm, hideMessage, readForm, setBusy, setFormEnabled, showErrors, showMessage } from '../lib/form';
import { activarIngresos, agregarIngreso, erroresDeIngresos, leerIngresos } from '../lib/ingresos';

const formulario = document.querySelector('[data-paso-fiador]');
const url = '/api/inscripcion/fiador';

loadData();
activarIngresos(formulario);
formulario.addEventListener('submit', saveData);

/**
 * Hace un GET y completa el formulario con el fiador guardado.
 *
 * GET /api/inscripcion/fiador
 */
async function loadData() {
    setFormEnabled(formulario, false);
    setBusy(formulario, true);

    try {
        const { data } = await http.get(url);
        fillForm(formulario, data ?? {});
        data?.ingresos.forEach((ingreso) => agregarIngreso(formulario, ingreso));

        if (!data?.ingresos.length) {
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
 * Envía los datos y los ingresos y, si sale bien, pasa al paso siguiente.
 *
 * PUT /api/inscripcion/fiador
 */
async function saveData(evento) {
    evento.preventDefault();
    clearErrors(formulario);
    hideMessage(formulario);
    setBusy(formulario, true);

    try {
        await http.put(url, { ...readForm(formulario), ingresos: leerIngresos(formulario) });
        await subirDocumentos(formulario);
        window.location.href = formulario.dataset.siguiente;
    } catch (error) {
        const errores = error.errors ?? {};
        showMessage(formulario, errores.ingresos?.[0] ?? error.message, 'error');
        showErrors(formulario, erroresDeIngresos(formulario, errores));
        setBusy(formulario, false);
    }
}
