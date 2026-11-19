/**
 * Lista de hijos del paso "Identidad" (solo Estudio): agregar, quitar, cargar y guardar, sin tope. Dentro de la tarjeta
 * de cada hijo están también los documentos que se le piden (por ejemplo el DNI), para elegir los archivos ahí mismo.
 *
 * API:  GET y PUT  /api/inscription/children   (la URL viene en data-url-api de la sección)
 *       POST y DELETE /api/inscription/documents  (data-url-documentos: sube o saca el documento de un hijo)
 * HTML: la sección y la plantilla de cada hijo están en student/inscription/identity.blade.php
 *
 * Cómo funciona, en simple:
 *  1. Cada hijo es una "fila" que se clona de la plantilla.
 *  2. Después de agregar o quitar, `numerarFilas` les pone nombres hijos.0.dni, hijos.1.dni, etc.
 *     Con esos nombres los errores del servidor ("hijos.1.dni") caen en el campo correcto.
 *  3. Al guardar se envía la lista completa; el servidor agrega, mantiene o quita según corresponda.
 *  4. Los documentos: cada fila dibuja un campo de archivo por cada documento que se pide a un hijo
 *     (data-requisitos-hijo, que arma el servidor). Elegir un archivo NO lo sube: se sube después de guardar a los hijos,
 *     porque recién ahí cada hijo tiene su número (la clave del documento es "tipo:hijo:número").
 *
 * Dónde tocar:
 *  - Agregar un dato por hijo: un bloque más en la plantilla del blade + el nombre en `CAMPOS_DEL_HIJO`.
 *  - Qué documentos se piden a cada hijo: el servidor (DocumentosService::plantillaDeHijo), no este archivo.
 *  - Cómo se ve cada documento: la plantilla `data-plantilla-documento-hijo` del blade.
 */
import { http } from '../lib/http.js';
import { aceptar, escribirRechazo, formatosLegibles, pintarEtiquetaDeEstado, tamanio } from '../lib/documentos.js';

/** Los datos que tiene cada hijo. Tienen que coincidir con los `data-campo` de la plantilla. */
const CAMPOS_DEL_HIJO = ['dni', 'nombre', 'apellido', 'fecha_nacimiento'];

/**
 * Prepara la sección de hijos y devuelve dos funciones para usar desde el paso:
 *  - cargarHijos(): trae los hijos del servidor y los muestra.
 *  - guardarHijos(): envía la lista al servidor (si falla, lanza el error de la API), sube los archivos elegidos y dice
 *    si el alumno puede seguir: { continuar, mensaje?, tono? }.
 */
export function iniciarHijos(seccion) {
    const urlApi = seccion.dataset.urlApi;
    const urlDocumentos = seccion.dataset.urlDocumentos;
    const lista = seccion.querySelector('[data-lista-hijos]');
    const plantilla = seccion.querySelector('[data-plantilla-hijo]');
    const plantillaDocumento = seccion.querySelector('[data-plantilla-documento-hijo]');
    const mensajeSinHijos = seccion.querySelector('[data-sin-hijos]');

    /** Qué documentos se le piden a cada hijo (siempre los mismos). */
    const requisitos = JSON.parse(seccion.dataset.requisitosHijo || '[]');

    /** Por cada fila: los archivos elegidos que todavía no se subieron (tipo de documento => archivo). */
    const elegidosDe = new WeakMap();
    /** Por cada fila: los documentos que el servidor tiene guardados de ese hijo. */
    const guardadosDe = new WeakMap();
    /** Por cada fila: el error de la última subida (tipo de documento => mensaje). */
    const erroresDe = new WeakMap();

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

    /**
     * Envía la lista completa y, con los hijos ya guardados, sube los archivos elegidos. Vuelve a mostrar lo que quedó.
     *
     * @returns {Promise<{continuar: boolean, mensaje?: string, tono?: 'success'|'error'}>}
     */
    async function guardarHijos() {
        // Los hijos que ya existían antes de guardar (para avisar solo de los documentos de los nuevos).
        const idsAntes = new Set(filas().map((fila) => fila.dataset.personaId).filter(Boolean));

        const { data: guardados } = await http.put(urlApi, { hijos: leerHijos() });

        const fallidos = await subirElegidos(guardados);

        const { data: actualizados } = await http.get(urlApi);

        mostrarHijos(actualizados, fallidos);

        if (fallidos.size > 0) {
            return {
                continuar: false,
                tono: 'error',
                mensaje: 'Guardamos tus datos, pero no pudimos subir algún archivo de tus hijos. Revisá los mensajes en cada hijo.',
            };
        }

        const faltan = documentosQueFaltan(actualizados.filter((hijo) => !idsAntes.has(String(hijo.id))));

        if (faltan.length > 0) {
            return {
                continuar: false,
                tono: 'success',
                mensaje: `Guardamos tus datos. Ahora falta subir: ${faltan.join(', ')}. Elegí los archivos y tocá "Guardar y continuar".`,
            };
        }

        return { continuar: true };
    }

    /**
     * Sube los archivos elegidos de cada hijo (ya guardado). Devuelve los que fallaron, para volver a mostrarlos con su
     * error: Map(DNI del hijo => { archivos: Map(tipo => archivo), errores: Map(tipo => mensaje) }).
     */
    async function subirElegidos(guardados) {
        const fallidos = new Map();

        for (const fila of filas()) {
            const elegidos = elegidosDe.get(fila);
            const hijo = guardados.find((guardado) => guardado.dni === dniDe(fila));

            if (elegidos.size === 0 || hijo === undefined) {
                continue;
            }

            for (const [tipoId, archivo] of [...elegidos]) {
                try {
                    await subirArchivo(`${tipoId}:hijo:${hijo.id}`, archivo);
                } catch (error) {
                    const fallo = fallidos.get(hijo.dni) ?? { archivos: new Map(), errores: new Map() };

                    fallo.archivos.set(tipoId, archivo);
                    fallo.errores.set(tipoId, error.errors?.archivo?.[0] ?? error.errors?.clave?.[0] ?? error.message);
                    fallidos.set(hijo.dni, fallo);
                }
            }
        }

        return fallidos;
    }

    function subirArchivo(clave, archivo) {
        const datos = new FormData();
        datos.append('key', clave);
        datos.append('archivo', archivo);

        return http.upload(urlDocumentos, datos);
    }

    /** Lo que falta subir (obligatorio) de estos hijos, para avisar: ["DNI (frente) de Lucas Pérez", ...]. */
    function documentosQueFaltan(hijos) {
        return hijos.flatMap((hijo) =>
            requisitos
                .filter((requisito) => requisito.required && !hijo.documentos.some((pedido) => pedido.type_id === requisito.type_id && pedido.document))
                .map((requisito) => `${requisito.name} de ${hijo.nombre} ${hijo.apellido}`),
        );
    }

    /** Reemplaza lo que hay en pantalla por esta lista de hijos. `fallidos` conserva los archivos que no se pudieron subir. */
    function mostrarHijos(hijos, fallidos = new Map()) {
        lista.innerHTML = '';
        hijos.forEach((hijo) => agregarFila(hijo, fallidos.get(hijo.dni)));
        numerarFilas();
    }

    /** Agrega una fila (con los datos del hijo, o vacía) al final de la lista y la devuelve. */
    function agregarFila(hijo, fallo) {
        const fila = plantilla.content.firstElementChild.cloneNode(true);

        CAMPOS_DEL_HIJO.forEach((campo) => {
            fila.querySelector(`[data-campo="${campo}"]`).value = hijo[campo] ?? '';
        });

        fila.dataset.personaId = hijo.id ?? '';
        guardadosDe.set(fila, hijo.documentos ?? []);
        elegidosDe.set(fila, fallo?.archivos ?? new Map());
        erroresDe.set(fila, fallo?.errores ?? new Map());

        lista.appendChild(fila);
        dibujarDocumentos(fila);

        return fila;
    }

    /** El DNI de la fila, solo con números (así lo guarda el servidor). */
    function dniDe(fila) {
        return fila.querySelector('[data-campo="dni"]').value.replace(/\D/g, '');
    }

    /** Dibuja, dentro de la tarjeta del hijo, un campo de archivo por cada documento que se le pide. */
    function dibujarDocumentos(fila) {
        const bloque = fila.querySelector('[data-documentos-hijo]');

        bloque.hidden = requisitos.length === 0;
        bloque.querySelector('[data-lista-documentos-hijo]').replaceChildren(
            ...requisitos.map((requisito) => crearFilaDeDocumento(fila, requisito)),
        );
    }

    /** Un documento de un hijo, clonado de la plantilla. */
    function crearFilaDeDocumento(fila, requisito) {
        const item = plantillaDocumento.content.firstElementChild.cloneNode(true);
        const entrada = item.querySelector('input[type="file"]');
        const pedido = guardadosDe.get(fila).find((guardado) => guardado.type_id === requisito.type_id);
        const subida = pedido?.document ?? null;
        const elegido = elegidosDe.get(fila).get(requisito.type_id);
        // Un documento aprobado por la administración no se cambia ni se saca (el servidor también lo impide).
        const aprobado = subida?.status === 'aprobado';

        item.querySelector('[data-nombre]').textContent = requisito.name;
        item.querySelector('[data-obligatorio]').hidden = !requisito.required;
        item.querySelector('[data-opcional]').hidden = requisito.required;

        const ayuda = item.querySelector('[data-ayuda]');
        ayuda.textContent = requisito.help ?? '';
        ayuda.hidden = !requisito.help;

        item.querySelector('[data-formatos]').textContent = `Formatos: ${formatosLegibles(requisito.formats)}.`;

        pintarEtiquetaDeEstado(item.querySelector('[data-etiqueta-estado]'), subida, Boolean(elegido));

        const estado = item.querySelector('[data-estado]');

        if (elegido && subida) {
            estado.textContent = `Se reemplazará por «${elegido.name}» (${tamanio(elegido.size / 1024)}) al guardar.`;
        } else if (elegido) {
            estado.textContent = `Listo para subir: «${elegido.name}» (${tamanio(elegido.size / 1024)}). Se sube al guardar.`;
        } else if (aprobado) {
            estado.textContent = `${subida.original_name} (${tamanio(subida.size_kb)})`;
        } else if (subida?.status === 'rechazado') {
            escribirRechazo(estado, subida);
        } else if (subida) {
            estado.textContent = `${subida.original_name} (${tamanio(subida.size_kb)})`;
        } else {
            estado.textContent = requisito.required ? 'Falta subirlo.' : 'No subido.';
        }

        item.querySelector('[data-texto-subir]').textContent = elegido || subida ? 'Cambiar archivo' : 'Elegir archivo';
        item.querySelector('[data-etiqueta-subir]').hidden = aprobado;

        entrada.accept = aceptar(requisito.formats);
        entrada.addEventListener('change', () => {
            if (entrada.files[0]) {
                elegidosDe.get(fila).set(requisito.type_id, entrada.files[0]);
                erroresDe.get(fila).delete(requisito.type_id);
                dibujarDocumentos(fila);
            }
        });

        const enlaceVer = item.querySelector('[data-ver]');
        enlaceVer.hidden = !subida;

        if (subida) {
            enlaceVer.href = subida.url;
        }

        // Con un archivo elegido, el botón lo descarta; si no, saca el que ya estaba subido.
        const botonQuitar = item.querySelector('[data-quitar]');
        botonQuitar.hidden = (!elegido && !subida) || aprobado;
        botonQuitar.textContent = elegido ? 'Descartar el elegido' : 'Quitar';
        botonQuitar.addEventListener('click', () => (elegido ? descartar(fila, requisito) : quitar(fila, requisito, pedido)));

        const error = item.querySelector('[data-error]');
        const mensajeError = erroresDe.get(fila).get(requisito.type_id);
        error.textContent = mensajeError ?? '';
        error.hidden = !mensajeError;

        return item;
    }

    function descartar(fila, requisito) {
        elegidosDe.get(fila).delete(requisito.type_id);
        dibujarDocumentos(fila);
    }

    /** Saca un documento que ya estaba subido (pide confirmación). */
    async function quitar(fila, requisito, pedido) {
        if (!window.confirm('¿Seguro que querés sacar este archivo?')) {
            return;
        }

        try {
            await http.delete(`${urlDocumentos}/${pedido.document.id}`);
            pedido.document = null;
        } catch (error) {
            erroresDe.get(fila).set(requisito.type_id, error.message);
        }

        dibujarDocumentos(fila);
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
