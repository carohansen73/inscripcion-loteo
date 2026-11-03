/**
 * Lista de hijos del paso "Identidad" (solo Estudio): agregar, quitar, cargar y guardar, sin tope.
 *
 * API:  GET y PUT  /api/inscription/children   (la URL viene en data-url-api de la sección)
 * HTML: la sección y la plantilla de cada hijo están en student/inscription/identity.blade.php
 *
 * Cómo funciona, en simple:
 *  1. Cada hijo es una "fila" que se clona de la plantilla.
 *  2. Después de agregar o quitar, `numerarFilas` les pone nombres hijos.0.dni, hijos.1.dni, etc.
 *     Con esos nombres los errores del servidor ("hijos.1.dni") caen en el campo correcto.
 *  3. Al guardar se envía la lista completa; el servidor agrega, mantiene o quita según corresponda.
 *
 * Dónde tocar:
 *  - Agregar un dato por hijo: un bloque más en la plantilla del blade + el nombre en `leerHijos` y `cargarFila`.
 */
import { http } from '../lib/http.js';

/** Los datos que tiene cada hijo. Tienen que coincidir con los `data-campo` de la plantilla. */
const CAMPOS_DEL_HIJO = ['dni', 'nombre', 'apellido', 'fecha_nacimiento'];

/**
 * Prepara la sección de hijos y devuelve dos funciones para usar desde el paso:
 *  - cargarHijos(): trae los hijos del servidor y los muestra.
 *  - guardarHijos(): envía la lista al servidor (si falla, lanza el error de la API).
 */
export function iniciarHijos(seccion) {
    const urlApi = seccion.dataset.urlApi;
    const lista = seccion.querySelector('[data-lista-hijos]');
    const plantilla = seccion.querySelector('[data-plantilla-hijo]');
    const mensajeSinHijos = seccion.querySelector('[data-sin-hijos]');

    seccion.querySelector('[data-accion="agregar-hijo"]').addEventListener('click', () => {
        const fila = agregarFila({});

        numerarFilas();
        fila.querySelector('[data-campo="dni"]').focus();
    });

    lista.addEventListener('click', (evento) => {
        const botonQuitar = evento.target.closest('[data-accion="quitar-hijo"]');

        if (botonQuitar === null) {
            return;
        }

        botonQuitar.closest('[data-fila-hijo]').remove();
        numerarFilas();
    });

    /** Trae los hijos del servidor y los muestra. */
    async function cargarHijos() {
        const { data } = await http.get(urlApi);

        mostrarHijos(data);
    }

    /** Envía la lista completa. Con la respuesta vuelve a mostrar lo que quedó guardado. */
    async function guardarHijos() {
        const { data } = await http.put(urlApi, { hijos: leerHijos() });

        mostrarHijos(data);
    }

    /** Reemplaza lo que hay en pantalla por esta lista de hijos. */
    function mostrarHijos(hijos) {
        lista.innerHTML = '';
        hijos.forEach((hijo) => agregarFila(hijo));
        numerarFilas();
    }

    /** Agrega una fila (con los datos del hijo, o vacía) al final de la lista y la devuelve. */
    function agregarFila(hijo) {
        const fila = plantilla.content.firstElementChild.cloneNode(true);

        CAMPOS_DEL_HIJO.forEach((campo) => {
            fila.querySelector(`[data-campo="${campo}"]`).value = hijo[campo] ?? '';
        });

        lista.appendChild(fila);

        return fila;
    }

    /** Lee lo que hay en pantalla como una lista: [{ dni, nombre, apellido, fecha_nacimiento }, ...]. */
    function leerHijos() {
        return filas().map((fila) => {
            const hijo = {};

            CAMPOS_DEL_HIJO.forEach((campo) => {
                hijo[campo] = fila.querySelector(`[data-campo="${campo}"]`).value;
            });

            return hijo;
        });
    }

    /** Las filas que hay ahora en pantalla, en orden. */
    function filas() {
        return [...lista.querySelectorAll('[data-fila-hijo]')];
    }

    /**
     * Les pone a las filas su número ("Hijo 1", "Hijo 2"...) y los nombres hijos.0.dni, hijos.1.dni...
     * Se llama cada vez que se agrega o se quita una fila.
     */
    function numerarFilas() {
        filas().forEach((fila, posicion) => {
            fila.querySelector('[data-titulo-hijo]').textContent = `Hijo ${posicion + 1}`;

            CAMPOS_DEL_HIJO.forEach((campo) => {
                const nombre = `hijos.${posicion}.${campo}`;
                const control = fila.querySelector(`[data-campo="${campo}"]`);
                const etiqueta = fila.querySelector(`[data-etiqueta="${campo}"]`);
                const error = control.parentElement.querySelector('[data-error]');

                control.name = nombre;
                control.id = nombre;
                etiqueta.htmlFor = nombre;

                // Así showErrors (lib/form.js) encuentra dónde mostrar el error de este campo.
                error.dataset.errorFor = nombre;
                error.id = `${nombre}-error`;
            });
        });

        mensajeSinHijos.hidden = filas().length > 0;
    }

    return { cargarHijos, guardarHijos };
}
