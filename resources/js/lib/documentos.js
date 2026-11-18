/**
 * Sección "Documentos" de un paso: muestra los documentos que se piden en ese paso y deja elegir el
 * archivo de cada uno. Elegir un archivo NO lo sube: queda "listo para subir" y se sube cuando el
 * alumno aprieta "Guardar y continuar" (primero se guardan los datos del paso y después los archivos).
 *
 * API:  GET /api/inscription/documents?step=...   (qué se pide y qué ya está subido)
 *       POST /api/inscription/documents           (sube uno: key + archivo)
 *       DELETE /api/inscription/documents/{id}    (saca uno que ya estaba subido)
 * HTML: components/inscripcion/documentos.blade.php (la sección y la plantilla de cada fila).
 *
 * Uso desde el JS de un paso (ver paso-estudios.js):
 *     const documentos = iniciarDocumentos(formulario.querySelector('[data-documentos]'));
 *     documentos.cargar();                                  // al abrir el paso
 *     documentos.cargar({ ausente: true });                 // madre/padre: el desplegable cambió (ver abajo)
 *     // al guardar:
 *     const antes = documentos.claves();                    // antes de guardar los datos
 *     await http.put(...);                                  // se guardan los datos del paso
 *     const veredicto = await documentos.despuesDeGuardar(antes);   // se suben los archivos elegidos
 *     if (!veredicto.continuar) { ...mostrar veredicto.mensaje y quedarse... }
 *
 * Por qué se mira "antes": al guardar los datos pueden aparecer documentos nuevos (los de una madre
 * recién cargada, el DNI de un hijo nuevo, el comprobante de ausencia). Si quedan obligatorios sin
 * subir, se avisa una vez antes de dejar pasar al alumno.
 *
 * En madre y padre, al cambiar "¿Querés cargar los datos de esta persona?" se vuelve a pedir la lista con
 * `cargar({ ausente })`: el servidor devuelve lo que corresponde si ya estuviera guardado así (el comprobante de
 * ausencia en lugar de los documentos de la persona), y todo se guarda y se sube con un solo "Guardar y continuar".
 *
 * Dónde tocar:
 *  - Qué se pide en cada paso: el servidor (DocumentosService), no este archivo.
 *  - Cómo se ve cada fila: la plantilla del componente blade. Acá solo se completa con los datos.
 */
import { http } from './http.js';

/** Prepara la sección y devuelve las funciones para usar desde el paso. */
export function iniciarDocumentos(seccion) {
    const urlApi = seccion.dataset.urlApi;
    const paso = seccion.dataset.paso;
    const lista = seccion.querySelector('[data-lista-documentos]');
    const plantilla = seccion.querySelector('[data-plantilla-documento]');
    const mensajeVacio = seccion.querySelector('[data-sin-documentos]');

    /** Archivos elegidos que todavía no se subieron: clave del pedido => { file, tipoId, sujeto }. */
    const pendientes = new Map();
    /** Errores de la última subida, por clave del pedido. */
    const errores = new Map();
    let pedidosActuales = [];
    /** Solo madre/padre: lo que muestra el desplegable de ausencia (true, false) o null si no se usa. */
    let ausente = null;
    /** Para ignorar la respuesta de un pedido viejo si el alumno cambió el desplegable varias veces seguidas. */
    let ultimoPedido = 0;

    return { cargar, claves, despuesDeGuardar };

    /** Las claves de los documentos que se piden ahora (para comparar después de guardar). */
    function claves() {
        return pedidosActuales.map((pedido) => pedido.key);
    }

    /**
     * Trae lo que se pide en este paso y lo dibuja. Con `{ ausente }` (madre/padre) pide lo que corresponde según el
     * desplegable, aunque todavía no se haya guardado; esa elección se recuerda para las próximas cargas.
     */
    async function cargar(opciones) {
        if (opciones && 'ausente' in opciones) {
            ausente = opciones.ausente;
        }

        const consulta = ausente === null ? '' : `&ausente=${ausente ? 1 : 0}`;
        const numeroDePedido = ++ultimoPedido;

        try {
            const { data } = await http.get(`${urlApi}?step=${paso}${consulta}`);

            if (numeroDePedido !== ultimoPedido) {
                return;
            }

            pedidosActuales = data;
            dibujar();
        } catch (error) {
            mensajeVacio.textContent = error.message;
            mensajeVacio.hidden = false;
        }
    }

    function dibujar() {
        lista.replaceChildren(...pedidosActuales.map(crearFila));

        mensajeVacio.hidden = pedidosActuales.length > 0;
        mensajeVacio.textContent = 'En este paso no se piden documentos.';
    }

    /** Una fila por documento pedido, clonada de la plantilla. */
    function crearFila(pedido) {
        const fila = plantilla.content.firstElementChild.cloneNode(true);
        const entrada = fila.querySelector('input[type="file"]');
        const subida = pedido.document;
        const elegido = pendientes.get(pedido.key);
        // Un documento aprobado por la administración no se cambia ni se saca (el servidor también lo impide).
        const aprobado = subida?.status === 'aprobado';

        fila.querySelector('[data-nombre]').textContent = pedido.name;
        fila.querySelector('[data-obligatorio]').hidden = !pedido.required;
        fila.querySelector('[data-opcional]').hidden = pedido.required;

        const persona = fila.querySelector('[data-persona]');
        persona.textContent = pedido.person ?? '';
        persona.hidden = !pedido.person;

        const ayuda = fila.querySelector('[data-ayuda]');
        ayuda.textContent = pedido.help ?? '';
        ayuda.hidden = !pedido.help;

        fila.querySelector('[data-formatos]').textContent = `Formatos: ${formatosLegibles(pedido.formats)}.`;

        const estado = fila.querySelector('[data-estado]');
        const enlaceVer = fila.querySelector('[data-ver]');
        const botonQuitar = fila.querySelector('[data-quitar]');

        if (elegido && subida) {
            estado.textContent = `Se reemplazará por «${elegido.file.name}» (${tamanio(elegido.file.size / 1024)}) al guardar.`;
        } else if (elegido) {
            estado.textContent = `Listo para subir: «${elegido.file.name}» (${tamanio(elegido.file.size / 1024)}). Se sube al guardar.`;
        } else if (aprobado) {
            estado.textContent = `Aprobado: ${subida.original_name} (${tamanio(subida.size_kb)})`;
            estado.classList.add('text-green-700');
        } else if (subida?.status === 'rechazado') {
            estado.textContent = `Rechazado: ${subida.rejection_reason ?? 'sin motivo'}. Subí uno nuevo.`;
            estado.classList.add('text-red-700');
        } else if (subida) {
            estado.textContent = `Subido: ${subida.original_name} (${tamanio(subida.size_kb)})`;
            estado.classList.add('text-green-700');
        } else {
            estado.textContent = pedido.required ? 'Falta subirlo.' : 'No subido.';
        }

        fila.querySelector('[data-texto-subir]').textContent = elegido || subida ? 'Cambiar archivo' : 'Elegir archivo';

        entrada.accept = aceptar(pedido.formats);
        entrada.addEventListener('change', () => elegir(pedido, entrada));

        enlaceVer.hidden = !subida;

        if (subida) {
            enlaceVer.href = subida.url;
        }

        // Con un archivo elegido, el botón lo descarta; si no, saca el que ya estaba subido.
        fila.querySelector('[data-etiqueta-subir]').hidden = aprobado;
        botonQuitar.hidden = (!elegido && !subida) || aprobado;
        botonQuitar.textContent = elegido ? 'Descartar el elegido' : 'Quitar';
        botonQuitar.addEventListener('click', () => (elegido ? descartar(pedido) : quitar(fila, subida)));

        const error = fila.querySelector('[data-error]');
        const mensajeError = errores.get(pedido.key);
        error.textContent = mensajeError ?? '';
        error.hidden = !mensajeError;

        return fila;
    }

    /** El alumno eligió un archivo: queda anotado, todavía no se sube. */
    function elegir(pedido, entrada) {
        const archivo = entrada.files[0];

        if (!archivo) {
            return;
        }

        pendientes.set(pedido.key, { file: archivo, tipoId: pedido.type_id, sujeto: pedido.subject });
        errores.delete(pedido.key);
        dibujar();
    }

    function descartar(pedido) {
        pendientes.delete(pedido.key);
        dibujar();
    }

    /** Saca un archivo que ya estaba subido (pide confirmación). */
    async function quitar(fila, subida) {
        if (!window.confirm('¿Seguro que querés sacar este archivo?')) {
            return;
        }

        fila.setAttribute('aria-busy', 'true');
        fila.querySelectorAll('input, button').forEach((control) => {
            control.disabled = true;
        });

        try {
            await http.delete(`${urlApi}/${subida.id}`);
            await cargar();
        } catch (error) {
            await cargar();
            mostrarErrorEnFila(subida.id, error.message);
        }
    }

    /**
     * Para llamar justo DESPUÉS de guardar los datos del paso: sube los archivos elegidos y dice si
     * el alumno puede seguir.
     *
     * @param {string[]} clavesAntes lo que se pedía antes de guardar (de `claves()`)
     * @returns {Promise<{continuar: boolean, mensaje?: string, tono?: 'success'|'error'}>}
     */
    async function despuesDeGuardar(clavesAntes) {
        let frescos;

        try {
            ({ data: frescos } = await http.get(`${urlApi}?step=${paso}`));
        } catch (error) {
            return { continuar: false, mensaje: error.message, tono: 'error' };
        }

        let fallaron = 0;

        for (const [clave, elegido] of [...pendientes]) {
            pendientes.delete(clave);

            const destino = buscarDestino(frescos, clave, elegido);

            // Si ya no corresponde (por ejemplo, marcó a la madre como ausente), el archivo se descarta.
            if (!destino) {
                continue;
            }

            try {
                await subirArchivo(destino.key, elegido.file);
            } catch (error) {
                fallaron++;
                errores.set(destino.key, mensajeDeError(error));
            }
        }

        await cargar();

        if (fallaron > 0) {
            return {
                continuar: false,
                tono: 'error',
                mensaje: 'Guardamos tus datos, pero no pudimos subir algún archivo. Revisá los mensajes en los documentos.',
            };
        }

        const nuevosSinSubir = pedidosActuales.filter(
            (pedido) => pedido.required && pedido.enabled && !pedido.document && !clavesAntes.includes(pedido.key),
        );

        if (nuevosSinSubir.length > 0) {
            const nombres = nuevosSinSubir.map((pedido) => (pedido.person ? `${pedido.name} (${pedido.person})` : pedido.name));

            return {
                continuar: false,
                tono: 'success',
                mensaje: `Guardamos tus datos. Ahora falta subir: ${nombres.join(', ')}. Elegí los archivos y tocá "Guardar y continuar".`,
            };
        }

        return { continuar: true };
    }

    /**
     * A qué pedido corresponde un archivo elegido antes de guardar. La clave cambia cuando se guarda
     * a la persona por primera vez (pasa de "tipo:madre:0" a "tipo:madre:15"), así que si la clave
     * exacta ya no está se busca por tipo de documento y, si es único, ese.
     */
    function buscarDestino(frescos, clave, elegido) {
        const habilitados = frescos.filter((pedido) => pedido.enabled);

        return (
            habilitados.find((pedido) => pedido.key === clave) ??
            habilitados.find((pedido) => pedido.type_id === elegido.tipoId && pedido.subject === elegido.sujeto) ??
            (habilitados.filter((pedido) => pedido.type_id === elegido.tipoId).length === 1
                ? habilitados.find((pedido) => pedido.type_id === elegido.tipoId)
                : undefined)
        );
    }

    function subirArchivo(clave, archivo) {
        const datos = new FormData();
        datos.append('key', clave);
        datos.append('archivo', archivo);

        return http.upload(urlApi, datos);
    }

    function mensajeDeError(error) {
        return error.errors?.archivo?.[0] ?? error.errors?.key?.[0] ?? error.errors?.clave?.[0] ?? error.message;
    }

    /** Muestra un error en la fila del documento ya subido que tiene ese id. */
    function mostrarErrorEnFila(idDocumento, mensaje) {
        const pedido = pedidosActuales.find((item) => item.document?.id === idDocumento);

        if (pedido) {
            errores.set(pedido.key, mensaje);
            dibujar();
        }
    }
}

/** "PDF,JPG,PNG" => "PDF, JPG, PNG" */
function formatosLegibles(formatos) {
    return formatos.split(',').join(', ');
}

/** "PDF,JPG,PNG" => ".pdf,.jpg,.jpeg,.png" (lo que acepta el selector de archivos; el servidor igual revisa el contenido). */
function aceptar(formatos) {
    return formatos
        .toLowerCase()
        .split(',')
        .flatMap((extension) => (extension === 'jpg' ? ['.jpg', '.jpeg'] : [`.${extension}`]))
        .join(',');
}

function tamanio(kb) {
    return kb >= 1024 ? `${(kb / 1024).toFixed(1)} MB` : `${Math.round(kb)} KB`;
}
