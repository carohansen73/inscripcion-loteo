/**
 * Paso "Ingresos": carga y guarda con la API los ingresos de quien se inscribe.
 * HTML: ciudadano/inscripcion/ingresos.blade.php. Los controles están en el servidor (IngresosRequest).
 */
import { http } from '../lib/http';
import { clearErrors, hideMessage, setBusy, setFormEnabled, showErrors, showMessage } from '../lib/form';
import { agregarIngreso, bloquesDeIngreso, controlDeIngreso, leerIngresos, numerarIngresos } from '../lib/ingresos';

const formulario = document.querySelector('[data-paso-ingresos]');
const url = '/api/inscripcion/ingresos';

loadData();
formulario.addEventListener('submit', saveData);

formulario.querySelector('[data-agregar-ingreso]').addEventListener('click', () => {
    agregarIngreso(formulario).querySelector('select').focus();
});

formulario.addEventListener('click', (evento) => {
    const boton = evento.target.closest('[data-quitar-ingreso]');

    if (boton) {
        boton.closest('[data-ingreso]').remove();
        numerarIngresos(formulario);
    }
});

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
        window.location.href = formulario.dataset.siguiente;
    } catch (error) {
        showMessage(formulario, error.errors?.ingresos?.[0] ?? error.message, 'error');
        mostrarErrores(error.errors ?? {});
        setBusy(formulario, false);
    }
}

/** El servidor responde "ingresos.1.tipo" (posición): se traduce al name de ese bloque. */
function mostrarErrores(errores) {
    const bloques = bloquesDeIngreso(formulario);
    const porNombre = {};

    Object.entries(errores).forEach(([clave, mensajes]) => {
        const [, posicion, campo] = clave.split('.');

        if (campo) {
            porNombre[controlDeIngreso(bloques[posicion], campo).name] = mensajes;
        }
    });

    showErrors(formulario, porNombre);
}
