/**
 * Paso "Grupo familiar": agrega y quita tarjetas de integrantes, y las carga y guarda con la API.
 * HTML: ciudadano/inscripcion/grupo-familiar.blade.php y components/inscripcion/integrante.blade.php.
 * Los controles están en el servidor (GrupoFamiliarRequest).
 */
import { http } from '../lib/http';
import { clearErrors, hideMessage, setBusy, setFormEnabled, showErrors, showMessage } from '../lib/form';

/** Campos de texto de cada tarjeta (el checkbox "Tiene ingresos" va aparte). */
const CAMPOS = [
    'vinculo', 'dni', 'cuil', 'nombre', 'apellido', 'fecha_nacimiento', 'nacionalidad', 'estado_civil',
    'telefono', 'email',
];

/** Campos de cada ingreso de un integrante. */
const CAMPOS_INGRESO = ['tipo', 'monto_mensual', 'antiguedad_meses'];

const formulario = document.querySelector('[data-grupo-familiar]');
const url = '/api/inscripcion/grupo-familiar';
const lista = formulario.querySelector('[data-lista]');
const plantilla = formulario.querySelector('[data-plantilla]');
const sinIntegrantes = formulario.querySelector('[data-sin-integrantes]');
let proximo = 0;

loadData();
formulario.addEventListener('submit', saveData);

formulario.querySelector('[data-agregar]').addEventListener('click', () => {
    lista.querySelectorAll('[data-integrante]').forEach((tarjeta) => (tarjeta.open = false));
    agregar().querySelector('select').focus();
});

lista.addEventListener('click', (evento) => {
    if (evento.target.closest('[data-agregar-ingreso]')) {
        agregarIngreso(evento.target.closest('[data-integrante]'));
        return;
    }

    if (evento.target.closest('[data-quitar-ingreso]')) {
        const tarjeta = evento.target.closest('[data-integrante]');
        evento.target.closest('[data-ingreso]').remove();
        numerarIngresos(tarjeta);
        return;
    }

    // Los botones "Quitar" de los documentos no pasan por acá: este es el del integrante.
    const boton = evento.target.closest('[data-quitar]');

    if (!boton) {
        return;
    }

    const tarjeta = boton.closest('[data-integrante]');
    const tieneDatos = [...tarjeta.querySelectorAll('input, select')].some((c) => (c.type === 'checkbox' ? c.checked : c.value));

    if (!tieneDatos || window.confirm('¿Quitar este integrante? Se borra cuando guardes el paso.')) {
        tarjeta.remove();
        numerar();
    }
});

lista.addEventListener('change', (evento) => {
    const tarjeta = evento.target.closest('[data-integrante]');

    mostrarIngresos(tarjeta);
    resumir(tarjeta);
});

/**
 * Hace un GET y arma una tarjeta por cada integrante guardado.
 *
 * GET /api/inscripcion/grupo-familiar
 */
async function loadData() {
    setFormEnabled(formulario, false);
    setBusy(formulario, true);

    try {
        const { data } = await http.get(url);
        data.forEach(completar);

        if (!data.length && formulario.dataset.obligatorio === '1') {
            agregar();
        }

        numerar();
        setFormEnabled(formulario, true);
        setBusy(formulario, false);
    } catch (error) {
        // Si no se pudo cargar, queda bloqueado para no borrar integrantes al guardar una lista vacía.
        showMessage(formulario, error.message, 'error');
    }
}

/**
 * Envía la lista completa y, si sale bien, pasa al paso siguiente.
 *
 * PUT /api/inscripcion/grupo-familiar
 */
async function saveData(evento) {
    evento.preventDefault();
    clearErrors(formulario);
    hideMessage(formulario);
    setBusy(formulario, true);

    const tarjetas = [...lista.querySelectorAll('[data-integrante]')];

    try {
        await http.put(url, { integrantes: tarjetas.map(leer) });
        window.location.href = formulario.dataset.siguiente;
    } catch (error) {
        showMessage(formulario, error.errors?.integrantes?.[0] ?? error.message, 'error');
        mostrarErrores(tarjetas, error.errors ?? {});
        setBusy(formulario, false);
    }
}

/** El control de una tarjeta, por su nombre de campo (name="integrantes[0][dni]" → "dni"). */
function control(tarjeta, campo) {
    return tarjeta.querySelector(`[name$="[${campo}]"]`);
}

/** Lo cargado en una tarjeta, como lo espera la API. */
function leer(tarjeta) {
    const datos = Object.fromEntries(CAMPOS.map((campo) => [campo, control(tarjeta, campo).value]));
    datos.aporta_ingresos = control(tarjeta, 'aporta_ingresos').checked;
    datos.ingresos = datos.aporta_ingresos
        ? bloquesDeIngreso(tarjeta).map((bloque) => Object.fromEntries(CAMPOS_INGRESO.map((campo) => [campo, control(bloque, campo).value])))
        : [];

    return datos;
}

/** Crea una tarjeta con los datos de un integrante guardado. */
function completar(integrante) {
    const tarjeta = agregar();

    CAMPOS.forEach((campo) => (control(tarjeta, campo).value = integrante[campo] ?? ''));
    control(tarjeta, 'aporta_ingresos').checked = integrante.aporta_ingresos;
    integrante.ingresos.forEach((ingreso) => {
        const bloque = agregarIngreso(tarjeta);
        CAMPOS_INGRESO.forEach((campo) => (control(bloque, campo).value = ingreso[campo] ?? ''));
    });
    mostrarIngresos(tarjeta);
    resumir(tarjeta);
    tarjeta.open = false;
}

/** El servidor responde "integrantes.0.dni" o "integrantes.0.ingresos.1.tipo" (posiciones): se traduce al name del campo. */
function mostrarErrores(tarjetas, errores) {
    const porNombre = {};

    Object.entries(errores).forEach(([clave, mensajes]) => {
        const [, posicion, campo, posicionIngreso, campoIngreso] = clave.split('.');

        if (!campo) {
            return;
        }

        const tarjeta = tarjetas[posicion];
        tarjeta.open = true;

        let afectado = control(tarjeta, campo);

        if (campo === 'ingresos') {
            afectado = campoIngreso ? control(bloquesDeIngreso(tarjeta)[posicionIngreso], campoIngreso) : null;
        }

        if (afectado) {
            porNombre[afectado.name] = mensajes;
        } else {
            showMessage(formulario, mensajes[0], 'error');
        }
    });

    showErrors(formulario, porNombre);
}

function bloquesDeIngreso(tarjeta) {
    return [...tarjeta.querySelectorAll('[data-ingreso]')];
}

function agregarIngreso(tarjeta) {
    const lista = tarjeta.querySelector('[data-lista-ingresos]');
    const numero = Number(tarjeta.dataset.proximoIngreso ?? 0);
    tarjeta.dataset.proximoIngreso = numero + 1;

    lista.insertAdjacentHTML('beforeend', tarjeta.querySelector('[data-plantilla-ingreso]').innerHTML.replaceAll('__j__', numero));
    numerarIngresos(tarjeta);

    return lista.lastElementChild;
}

function numerarIngresos(tarjeta) {
    bloquesDeIngreso(tarjeta).forEach((bloque, i) => (bloque.querySelector('[data-titulo-ingreso]').textContent = `Ingreso ${i + 1}`));
}

function agregar() {
    const numero = proximo++;
    lista.insertAdjacentHTML('beforeend', plantilla.innerHTML.replaceAll('__i__', numero));
    lista.lastElementChild.dataset.numero = numero;
    numerar();

    return lista.lastElementChild;
}

function numerar() {
    const tarjetas = lista.querySelectorAll('[data-integrante]');

    tarjetas.forEach((tarjeta, i) => (tarjeta.querySelector('[data-titulo]').textContent = `Integrante ${i + 1}`));
    sinIntegrantes.hidden = tarjetas.length > 0;
}

/** Los ingresos se ven solo si está marcado "Tiene ingresos", y arrancan con uno vacío. */
function mostrarIngresos(tarjeta) {
    const ingresos = tarjeta.querySelector('[data-ingresos]');
    ingresos.hidden = ingresos.disabled = !control(tarjeta, 'aporta_ingresos').checked;

    if (!ingresos.hidden && !bloquesDeIngreso(tarjeta).length) {
        agregarIngreso(tarjeta);
    }
}

/** Nombre y vínculo en el encabezado, para reconocer la tarjeta plegada. */
function resumir(tarjeta) {
    const vinculo = control(tarjeta, 'vinculo');
    const nombre = `${control(tarjeta, 'nombre').value} ${control(tarjeta, 'apellido').value}`.trim();
    const partes = [nombre, vinculo.value && vinculo.selectedOptions[0].text].filter(Boolean);

    tarjeta.querySelector('[data-resumen]').textContent = partes.join(' · ');
}
