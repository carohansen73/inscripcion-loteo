/**
 * Paso "Revisar y enviar": muestra qué le falta a cada paso, abre la ventana del pliego y envía.
 * HTML: ciudadano/inscripcion/revisar.blade.php. Los controles están en el servidor (EnvioController).
 */
import { http } from '../lib/http';
import { hideMessage, showMessage } from '../lib/form';

const formulario = document.querySelector('[data-revisar]');
const ventana = document.querySelector('[data-pliego]');
const pliego = formulario.elements.acepta_pliego;
const boton = formulario.querySelector('[data-enviar]');
let completa = false;

loadData();
formulario.addEventListener('submit', saveData);
pliego.addEventListener('change', actualizarBoton);
document.querySelector('[data-pliego-abrir]').addEventListener('click', () => ventana.showModal());

// Se cierra con el botón, tocando fuera de la ventana o con Escape (esto último ya lo hace <dialog>).
ventana.addEventListener('click', (evento) => {
    if (evento.target === ventana || evento.target.closest('[data-pliego-cerrar]')) {
        ventana.close();
    }
});

/** El botón se habilita solo con todos los pasos completos y el pliego aceptado. */
function actualizarBoton() {
    boton.disabled = !(completa && pliego.checked);
}

/** GET /api/inscripcion/revision */
async function loadData() {
    try {
        const { data } = await http.get('/api/inscripcion/revision');

        Object.entries(data.pasos).forEach(([paso, faltan]) => {
            const item = document.querySelector(`[data-paso="${paso}"]`);
            item.querySelector('[data-estado]').textContent = faltan.length ? 'Falta completar' : 'Completo';
            item.querySelector('[data-estado]').classList.add(faltan.length ? 'text-red-600' : 'text-green-700');
            item.querySelector('[data-faltantes]').replaceChildren(
                ...faltan.map((texto) => Object.assign(document.createElement('li'), { textContent: texto })),
            );
        });

        completa = data.completa;
        actualizarBoton();
    } catch (error) {
        showMessage(formulario, error.message, 'error');
    }
}

/** POST /api/inscripcion/enviar */
async function saveData(evento) {
    evento.preventDefault();

    if (!window.confirm('Una vez enviada no vas a poder modificarla. ¿Enviar la inscripción?')) {
        return;
    }

    hideMessage(formulario);
    boton.disabled = true;

    try {
        await http.post('/api/inscripcion/enviar', { acepta_pliego: pliego.checked });
        window.location.href = formulario.dataset.siguiente;
    } catch (error) {
        showMessage(formulario, error.errors?.acepta_pliego?.[0] ?? error.message, 'error');
        // Puede haber cambiado lo que falta (ej. otra pestaña).
        await loadData();
    }
}
