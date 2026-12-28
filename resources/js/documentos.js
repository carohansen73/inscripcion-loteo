/**
 * Recuadros para adjuntar documentos (components/inscripcion/documentos.blade.php). Todavía no suben nada,
 * y el control de formato y peso es solo un aviso: el servidor tiene que validar de nuevo.
 *
 * Escucha en todo el documento para que funcione también con las tarjetas de integrantes que se agregan después.
 */
document.addEventListener('change', (evento) => {
    const input = evento.target;

    if (input.type !== 'file' || !input.closest('[data-adjunto]')) {
        return;
    }

    const archivo = input.files[0];
    const problema = archivo ? revisar(input, archivo) : '';

    if (problema) {
        input.value = '';
    }

    pintar(input, problema ? null : archivo, problema);
});

document.addEventListener('click', (evento) => {
    const boton = evento.target.closest('[data-adjunto-quitar]');

    if (boton) {
        const input = boton.closest('[data-adjunto]').querySelector('input[type="file"]');
        input.value = '';
        pintar(input, null);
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

function pintar(input, archivo, problema = '') {
    const recuadro = input.closest('[data-adjunto]');
    const parte = (nombre) => recuadro.querySelector(`[data-adjunto-${nombre}]`);
    const vista = parte('vista');
    const esFoto = Boolean(archivo?.type.startsWith('image/'));

    if (vista.src) {
        URL.revokeObjectURL(vista.src);
        vista.removeAttribute('src');
    }

    if (esFoto) {
        vista.src = URL.createObjectURL(archivo);
    }

    vista.hidden = !esFoto;
    parte('icono').classList.toggle('hidden', esFoto);
    parte('estado').textContent = archivo ? `${archivo.name} · ${peso(archivo.size)}` : 'Sin archivo';
    parte('elegir').textContent = archivo ? 'Cambiar' : 'Adjuntar';
    parte('quitar').hidden = !archivo;
    parte('error').textContent = problema;
    parte('error').hidden = !problema;
    recuadro.toggleAttribute('data-cargado', Boolean(archivo));
}

function peso(bytes) {
    return bytes < 1024 * 1024
        ? `${Math.max(1, Math.round(bytes / 1024))} KB`
        : `${(bytes / 1024 / 1024).toLocaleString('es-AR', { maximumFractionDigits: 1 })} MB`;
}
