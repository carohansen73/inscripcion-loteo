/**
 * Recuadros para adjuntar documentos (components/inscripcion/documentos.blade.php).
 *
 * Al elegir un archivo queda pendiente; se sube cuando la pantalla llama a `subirDocumentos` (al guardar el paso).
 * Los ya subidos se listan con `cargarDocumentos` y "Quitar" los borra en el momento.
 * El control de formato y peso de acá es solo un aviso: el que manda es el servidor.
 * Escucha en todo el documento para que funcione también con las tarjetas de integrantes que se agregan después.
 */
import { ApiError, http } from './lib/http';

const url = '/api/inscripcion/documentos';
const pendientes = new WeakMap(); // input → archivos elegidos sin subir
const subidos = new WeakMap(); // input → documentos que ya están en el servidor

const sinSubir = (input) => pendientes.get(input) ?? [];
const enServidor = (input) => subidos.get(input) ?? [];
const recuadroDe = (input) => input.closest('[data-adjunto]');
const inputsDe = (contenedor) => [...contenedor.querySelectorAll('[data-adjunto] input[type="file"]')];

/** DNI de la tarjeta, si el recuadro es de un integrante. */
function dniDe(input) {
    const tarjeta = input.closest('[data-integrante]');

    return tarjeta ? tarjeta.querySelector('[name$="[dni]"]').value.replace(/[\s.]/g, '') : '';
}

/** Muestra en cada recuadro lo que ya está subido. */
export async function cargarDocumentos(formulario) {
    const { data } = await http.get(url);

    inputsDe(formulario).forEach((input) => {
        const { tipo, de } = recuadroDe(input).dataset;
        const dni = de === 'integrante' ? dniDe(input) : null;

        subidos.set(input, data.filter((d) => d.tipo === tipo && d.de === de && d.dni === dni));
        pintar(input);
    });
}

/** Sube los archivos pendientes, de a uno. Si uno falla, lo marca en su recuadro y corta. */
export async function subirDocumentos(formulario) {
    for (const input of inputsDe(formulario)) {
        // Los de una sección oculta (ej. ingresos de quien ya no tiene) no se mandan.
        if (input.matches(':disabled')) {
            continue;
        }

        while (sinSubir(input).length) {
            const [archivo, ...resto] = sinSubir(input);
            const { tipo, de } = recuadroDe(input).dataset;
            const datos = new FormData();
            datos.append('tipo', tipo);
            datos.append('de', de);
            datos.append('dni', dniDe(input));
            datos.append('archivo', archivo);

            try {
                const { data } = await http.upload(url, datos);
                pendientes.set(input, resto);
                subidos.set(input, [...enServidor(input), data]);
                pintar(input);
            } catch (error) {
                const motivo = error.errors?.archivo?.[0] ?? Object.values(error.errors ?? {})[0]?.[0] ?? error.message;
                const tarjeta = input.closest('details');

                if (tarjeta) {
                    tarjeta.open = true;
                }

                pintar(input, motivo);
                recuadroDe(input).scrollIntoView({ block: 'center' });

                throw new ApiError(error.status, `No se pudo subir "${archivo.name}": ${motivo}`);
            }
        }
    }
}

document.addEventListener('change', (evento) => {
    const input = evento.target;

    if (input.type !== 'file' || !input.closest('[data-adjunto]')) {
        return;
    }

    const maximo = Number(input.dataset.cantidad);
    const archivos = [...sinSubir(input)];
    let problema = '';

    for (const archivo of input.files) {
        const motivo = revisar(input, archivo);

        if (motivo) {
            problema = motivo;
        } else if (enServidor(input).length + archivos.length < maximo) {
            archivos.push(archivo);
        } else {
            problema = `Se pueden adjuntar hasta ${maximo} archivos.`;
        }
    }

    input.value = ''; // permite volver a elegir el mismo archivo
    pendientes.set(input, archivos);
    pintar(input, problema);
});

document.addEventListener('click', async (evento) => {
    const boton = evento.target.closest('[data-adjunto-quitar]');

    if (!boton) {
        return;
    }

    const fila = boton.closest('li');
    const posicion = [...fila.parentElement.children].indexOf(fila);
    const input = recuadroDe(boton).querySelector('input[type="file"]');
    const guardados = enServidor(input);

    if (posicion < guardados.length) {
        if (!window.confirm('¿Quitar este archivo? Se borra en el momento.')) {
            return;
        }

        boton.disabled = true;

        try {
            await http.delete(`${url}/${guardados[posicion].id}`);
        } catch (error) {
            boton.disabled = false;
            pintar(input, error.message);
            return;
        }

        subidos.set(input, guardados.filter((_, i) => i !== posicion));
    } else {
        pendientes.set(input, sinSubir(input).filter((_, i) => i !== posicion - guardados.length));
    }

    pintar(input);
    input.focus();
});

/** Texto del problema que tiene el archivo, o '' si sirve. */
function revisar(input, archivo) {
    const extension = `.${archivo.name.split('.').pop().toLowerCase()}`;

    if (!input.accept.split(',').includes(extension)) {
        return `Formato no permitido. Se acepta: ${input.accept.replaceAll('.', '').replaceAll(',', ', ').toUpperCase()}.`;
    }

    const maximoKb = Number(extension === '.pdf' ? input.dataset.maxPdf : input.dataset.maxFoto);

    return archivo.size > maximoKb * 1024
        ? `El archivo pesa ${peso(archivo.size)} y el máximo es ${peso(maximoKb * 1024)}.`
        : '';
}

/** Redibuja el recuadro: primero lo ya subido y después lo pendiente. */
function pintar(input, problema = '') {
    const recuadro = recuadroDe(input);
    const lista = recuadro.querySelector('[data-adjunto-lista]');
    const maximo = Number(input.dataset.cantidad);
    const total = enServidor(input).length + sinSubir(input).length;

    lista.querySelectorAll('img[src^="blob:"]').forEach((vista) => URL.revokeObjectURL(vista.src));
    lista.replaceChildren(
        ...enServidor(input).map((documento) => filaSubida(recuadro, documento)),
        ...sinSubir(input).map((archivo) => filaPendiente(recuadro, archivo)),
    );

    recuadro.querySelector('[data-adjunto-zona]').hidden = total >= maximo;

    if (maximo > 1) {
        recuadro.querySelector('[data-adjunto-accion]').textContent = total ? 'Agregar otro archivo' : `Elegir ${maximo} archivos`;
    }

    const error = recuadro.querySelector('[data-adjunto-error]');
    error.textContent = problema;
    error.hidden = !problema;
}

function fila(recuadro, texto) {
    const nueva = recuadro.querySelector('[data-adjunto-fila]').content.firstElementChild.cloneNode(true);
    nueva.querySelector('[data-fila-nombre]').textContent = texto;

    return nueva;
}

function filaSubida(recuadro, documento) {
    const nueva = fila(recuadro, `${documento.nombre} · ${peso(documento.tamano_kb * 1024)} · Subido`);
    const ver = nueva.querySelector('[data-fila-ver]');
    ver.href = documento.url;
    ver.hidden = false;
    nueva.querySelector('[data-adjunto-quitar]').hidden = !documento.se_puede_quitar;

    return nueva;
}

function filaPendiente(recuadro, archivo) {
    const nueva = fila(recuadro, `${archivo.name} · ${peso(archivo.size)} · Se sube al guardar`);

    if (archivo.type.startsWith('image/')) {
        const vista = nueva.querySelector('[data-fila-vista]');
        vista.src = URL.createObjectURL(archivo);
        vista.hidden = false;
        nueva.querySelector('[data-fila-icono]').classList.add('hidden');
    }

    return nueva;
}

function peso(bytes) {
    return bytes < 1024 * 1024
        ? `${Math.max(1, Math.round(bytes / 1024))} KB`
        : `${(bytes / 1024 / 1024).toLocaleString('es-AR', { maximumFractionDigits: 1 })} MB`;
}
