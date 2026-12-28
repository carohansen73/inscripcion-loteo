/**
 * Recuadros para adjuntar documentos (components/inscripcion/documentos.blade.php). Todavía no suben nada,
 * y el control de formato y peso es solo un aviso: el servidor tiene que validar de nuevo.
 *
 * Cada recuadro admite `data-cantidad` archivos, que se pueden elegir juntos o de a uno.
 * Escucha en todo el documento para que funcione también con las tarjetas de integrantes que se agregan después.
 */
const elegidos = new WeakMap(); // input → archivos que tiene

document.addEventListener('change', (evento) => {
    const input = evento.target;

    if (input.type !== 'file' || !input.closest('[data-adjunto]')) {
        return;
    }

    const maximo = Number(input.dataset.cantidad);
    const archivos = maximo > 1 ? [...(elegidos.get(input) ?? [])] : [];
    let problema = '';

    for (const archivo of input.files) {
        const motivo = revisar(input, archivo);

        if (motivo) {
            problema = motivo;
        } else if (archivos.length < maximo) {
            archivos.push(archivo);
        } else {
            problema = `Se pueden adjuntar hasta ${maximo} archivos.`;
        }
    }

    guardar(input, archivos, problema);
});

document.addEventListener('click', (evento) => {
    const boton = evento.target.closest('[data-adjunto-quitar]');

    if (boton) {
        const fila = boton.closest('li');
        const posicion = [...fila.parentElement.children].indexOf(fila);
        const input = boton.closest('[data-adjunto]').querySelector('input[type="file"]');

        guardar(input, elegidos.get(input).filter((_, i) => i !== posicion));
        input.focus();
    }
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

/** Deja esos archivos en el input y redibuja el recuadro. */
function guardar(input, archivos, problema = '') {
    const transferencia = new DataTransfer();
    archivos.forEach((archivo) => transferencia.items.add(archivo));
    input.files = transferencia.files;
    elegidos.set(input, archivos);

    const recuadro = input.closest('[data-adjunto]');
    const lista = recuadro.querySelector('[data-adjunto-lista]');
    const maximo = Number(input.dataset.cantidad);

    lista.querySelectorAll('img[src]').forEach((vista) => URL.revokeObjectURL(vista.src));
    lista.replaceChildren(...archivos.map((archivo) => fila(recuadro, archivo)));

    recuadro.querySelector('[data-adjunto-zona]').hidden = archivos.length >= maximo;

    if (maximo > 1) {
        recuadro.querySelector('[data-adjunto-accion]').textContent = archivos.length
            ? 'Agregar otro archivo'
            : `Elegir ${maximo} archivos`;
    }

    const error = recuadro.querySelector('[data-adjunto-error]');
    error.textContent = problema;
    error.hidden = !problema;
}

function fila(recuadro, archivo) {
    const nueva = recuadro.querySelector('[data-adjunto-fila]').content.firstElementChild.cloneNode(true);
    nueva.querySelector('[data-fila-nombre]').textContent = `${archivo.name} · ${peso(archivo.size)}`;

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
