/**
 * Paso "Grupo familiar": agrega y quita tarjetas de integrantes, y las carga y guarda con la API.
 * HTML: ciudadano/inscripcion/grupo-familiar.blade.php y components/inscripcion/integrante.blade.php.
 * Los controles están en el servidor (GrupoFamiliarRequest).
 */
import { cargarDocumentos, subirDocumentos } from '../documentos';
import { http } from '../lib/http';
import { clearErrors, hideMessage, setBusy, setFormEnabled, showErrors, showMessage } from '../lib/form';
import { agregarIngreso, bloquesDeIngreso, controlDeIngreso, leerIngresos, numerarIngresos } from '../lib/ingresos';

/** Campos de texto de cada tarjeta (el checkbox "Tiene ingresos" va aparte). */
const CAMPOS = [
    'vinculo', 'dni', 'cuil', 'nombre', 'apellido', 'fecha_nacimiento', 'nacionalidad', 'estado_civil',
    'telefono', 'email',
];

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

    // Con otro DNI es otra persona: se vuelve a saber al guardar.
    if (evento.target === control(tarjeta, 'dni')) {
        delete tarjeta.dataset.excepcion;
    }

    mostrarIngresos(tarjeta);
    mostrarDeMenor(tarjeta);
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
        await cargarDocumentos(formulario);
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
        const { data } = await http.put(url, { integrantes: tarjetas.map(leer) });
        const nuevas = pedirExcepciones(tarjetas, data);
        await subirDocumentos(formulario);

        // Recién al guardar se sabe: se muestra el pedido antes de seguir.
        if (nuevas) {
            showMessage(formulario, 'Guardamos tu grupo familiar. Falta la declaración de excepción de un menor: subila o continuá y hacelo después.', 'error');
            setBusy(formulario, false);
            return;
        }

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
    datos.ingresos = datos.aporta_ingresos ? leerIngresos(tarjeta) : [];

    return datos;
}

/** Crea una tarjeta con los datos de un integrante guardado. */
function completar(integrante) {
    const tarjeta = agregar();

    CAMPOS.forEach((campo) => (control(tarjeta, campo).value = integrante[campo] ?? ''));
    control(tarjeta, 'aporta_ingresos').checked = integrante.aporta_ingresos;
    integrante.ingresos.forEach((ingreso) => agregarIngreso(tarjeta, ingreso));
    tarjeta.dataset.excepcion = integrante.pide_excepcion ? '1' : '';
    mostrarIngresos(tarjeta);
    mostrarDeMenor(tarjeta);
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
            afectado = campoIngreso ? controlDeIngreso(bloquesDeIngreso(tarjeta)[posicionIngreso], campoIngreso) : null;
        }

        if (afectado) {
            porNombre[afectado.name] = mensajes;
        } else {
            showMessage(formulario, mensajes[0], 'error');
        }
    });

    showErrors(formulario, porNombre);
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

/** Muestra los documentos que solo se piden a menores. */
function mostrarDeMenor(tarjeta) {
    const fecha = control(tarjeta, 'fecha_nacimiento').value;
    const nacimiento = new Date(`${fecha}T00:00`);
    /** ¿Ya cumplió esa cantidad de años? */
    const cumplio = (anios) => {
        const limite = new Date();
        limite.setFullYear(limite.getFullYear() - Number(anios));

        return nacimiento <= limite;
    };
    const esMenor = fecha !== '' && !cumplio(formulario.dataset.mayoria);

    [
        ['[data-solo-menor]', esMenor && cumplio(formulario.dataset.edadEscolar)],
        ['[data-excepcion]', esMenor && tarjeta.dataset.excepcion === '1'],
    ].forEach(([selector, visible]) => {
        const grupo = tarjeta.querySelector(selector);
        grupo.hidden = grupo.disabled = !visible;
    });
}

/** Muestra el pedido de excepción a quien corresponda. Devuelve true si apareció alguno que no estaba. */
function pedirExcepciones(tarjetas, integrantes) {
    let aparecio = false;

    tarjetas.forEach((tarjeta) => {
        const dni = control(tarjeta, 'dni').value.replace(/[\s.]/g, '');
        const integrante = integrantes.find((i) => i.dni === dni);

        if (integrante?.pide_excepcion && tarjeta.dataset.excepcion !== '1') {
            tarjeta.dataset.excepcion = '1';
            tarjeta.open = true;
            mostrarDeMenor(tarjeta);
            aparecio = true;
        }
    });

    return aparecio;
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
