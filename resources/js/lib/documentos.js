/**
 * Sección "Documentos" de un paso: muestra los documentos que se piden en ese paso, deja subir
 * cada uno (se envía solo, aparte de "Guardar"), reemplazarlo y quitarlo.
 *
 * API:  GET /api/inscription/documents?step=...   (qué se pide y qué ya está subido)
 *       POST /api/inscription/documents           (sube uno: key + archivo)
 *       DELETE /api/inscription/documents/{id}    (lo saca)
 * HTML: components/inscripcion/documentos.blade.php (la sección y la plantilla de cada fila).
 *
 * Uso desde el JS de un paso:
 *     const documentos = iniciarDocumentos(formulario.querySelector('[data-documentos]'));
 *     await documentos.cargar();   // al abrir el paso y después de guardar los datos de una persona
 *
 * Dónde tocar:
 *  - Qué se pide en cada paso: el servidor (DocumentosService), no este archivo.
 *  - Cómo se ve cada fila: la plantilla del componente blade. Acá solo se completa con los datos.
 */
import { http } from './http.js';

/** Prepara la sección y devuelve `cargar()`, que trae la lista del servidor y la dibuja. */
export function iniciarDocumentos(seccion) {
    const urlApi = seccion.dataset.urlApi;
    const paso = seccion.dataset.paso;
    const lista = seccion.querySelector('[data-lista-documentos]');
    const plantilla = seccion.querySelector('[data-plantilla-documento]');
    const mensajeVacio = seccion.querySelector('[data-sin-documentos]');
    const avisoGuardar = seccion.querySelector('[data-aviso-guardar]');

    return { cargar };

    /** Trae lo que se pide en este paso y lo dibuja. */
    async function cargar() {
        try {
            const { data } = await http.get(`${urlApi}?step=${paso}`);

            dibujar(data);
        } catch (error) {
            mensajeVacio.textContent = error.message;
            mensajeVacio.hidden = false;
        }
    }

    function dibujar(pedidos) {
        lista.replaceChildren(...pedidos.map(crearFila));

        mensajeVacio.hidden = pedidos.length > 0;
        mensajeVacio.textContent = 'En este paso no se piden documentos.';

        // El botón "Guardar" de la sección solo se ofrece si hay algún documento esperando datos guardados.
        if (avisoGuardar) {
            avisoGuardar.hidden = !pedidos.some((pedido) => !pedido.enabled);
        }
    }

    /** Una fila por documento pedido, clonada de la plantilla. */
    function crearFila(pedido) {
        const fila = plantilla.content.firstElementChild.cloneNode(true);
        const entrada = fila.querySelector('input[type="file"]');
        const subida = pedido.document;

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
        const etiquetaSubir = fila.querySelector('[data-etiqueta-subir]');
        const enlaceVer = fila.querySelector('[data-ver]');
        const botonQuitar = fila.querySelector('[data-quitar]');

        if (!pedido.enabled) {
            estado.textContent = 'Primero guardá los datos de esta persona.';
            etiquetaSubir.hidden = true;
        } else if (subida) {
            estado.textContent = `Subido: ${subida.original_name} (${tamanio(subida.size_kb)})`;
            estado.classList.add('text-green-700');
            fila.querySelector('[data-texto-subir]').textContent = 'Reemplazar';
        } else {
            estado.textContent = pedido.required ? 'Falta subirlo.' : 'No subido.';
        }

        entrada.accept = aceptar(pedido.formats);
        entrada.addEventListener('change', () => subir(fila, pedido, entrada));

        enlaceVer.hidden = !subida;
        botonQuitar.hidden = !subida;

        if (subida) {
            enlaceVer.href = subida.url;
            botonQuitar.addEventListener('click', () => quitar(fila, subida));
        }

        return fila;
    }

    /** Sube el archivo elegido. Si sale bien, vuelve a dibujar la lista. */
    async function subir(fila, pedido, entrada) {
        const archivo = entrada.files[0];

        if (!archivo) {
            return;
        }

        const datos = new FormData();
        datos.append('key', pedido.key);
        datos.append('archivo', archivo);

        ocupada(fila, true, 'Subiendo...');

        try {
            await http.upload(urlApi, datos);
            await cargar();
        } catch (error) {
            ocupada(fila, false);
            entrada.value = '';
            mostrarError(fila, error.errors?.archivo?.[0] ?? error.errors?.key?.[0] ?? error.errors?.clave?.[0] ?? error.message);
        }
    }

    async function quitar(fila, subida) {
        if (!window.confirm('¿Seguro que querés sacar este archivo?')) {
            return;
        }

        ocupada(fila, true, 'Quitando...');

        try {
            await http.delete(`${urlApi}/${subida.id}`);
            await cargar();
        } catch (error) {
            ocupada(fila, false);
            mostrarError(fila, error.message);
        }
    }

    /** Mientras sube o quita, la fila no se puede tocar y muestra qué está pasando. */
    function ocupada(fila, estaOcupada, texto = '') {
        fila.setAttribute('aria-busy', String(estaOcupada));
        fila.querySelectorAll('input, button').forEach((control) => {
            control.disabled = estaOcupada;
        });
        fila.querySelector('[data-etiqueta-subir]').classList.toggle('opacity-50', estaOcupada);

        const error = fila.querySelector('[data-error]');
        error.hidden = true;

        if (estaOcupada) {
            fila.querySelector('[data-estado]').textContent = texto;
        }
    }

    function mostrarError(fila, mensaje) {
        const error = fila.querySelector('[data-error]');

        error.textContent = mensaje;
        error.hidden = false;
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
    return kb >= 1024 ? `${(kb / 1024).toFixed(1)} MB` : `${kb} KB`;
}
