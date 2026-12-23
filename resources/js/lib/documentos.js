/**
 * Recuadros para elegir documentos (components/inscripcion/documentos.blade.php).
 *
 * Al elegir un archivo controla el formato y el peso; si sirve, muestra el nombre, el tamaño y una miniatura si es
 * foto, con los botones "Cambiar" y "Quitar". Si no sirve, muestra el error y deja el recuadro vacío.
 *
 * Escucha en todo el documento, así también funciona con los recuadros que se agregan después
 * (por ejemplo, los de cada integrante del grupo familiar).
 */

const EXTENSIONES_FOTO = ['jpg', 'jpeg', 'png'];

export function activarDocumentos() {
    document.addEventListener('change', (evento) => {
        if (evento.target.matches('[data-documento-input]')) {
            elegir(evento.target);
        }
    });

    document.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-documento-quitar]');

        if (boton) {
            const input = boton.closest('[data-documento]').querySelector('[data-documento-input]');
            input.value = '';
            mostrar(input, null);
            input.focus();
        }
    });
}

function elegir(input) {
    const archivo = input.files[0] ?? null;
    const error = archivo ? validar(input, archivo) : null;

    if (error) {
        input.value = '';
    }

    mostrar(input, error ? null : archivo, error);
}

/** Devuelve el mensaje de error, o null si el archivo sirve. */
function validar(input, archivo) {
    const extension = archivo.name.split('.').pop().toLowerCase();
    const aceptadas = input.accept.split(',').map((e) => e.trim().replace('.', '').toLowerCase());

    if (!aceptadas.includes(extension)) {
        return `Este archivo no sirve: elegí uno en formato ${formatosLegibles(aceptadas)}.`;
    }

    const esFoto = EXTENSIONES_FOTO.includes(extension);
    const maxKb = Number(esFoto ? input.dataset.maxKbFoto : input.dataset.maxKbPdf);

    if (archivo.size > maxKb * 1024) {
        return `El archivo pesa ${tamano(archivo.size)} y el máximo es ${tamano(maxKb * 1024)}.`
            + (esFoto ? '' : ' Probá escanearlo con menos calidad o en blanco y negro.');
    }

    return null;
}

/** Pasa el recuadro a "vacío" o "elegido" y muestra u oculta el error. */
function mostrar(input, archivo, error = null) {
    const recuadro = input.closest('[data-documento]');
    const vacio = recuadro.querySelector('[data-documento-vacio]');
    const elegido = recuadro.querySelector('[data-documento-elegido]');
    const miniatura = recuadro.querySelector('[data-documento-miniatura]');
    const icono = recuadro.querySelector('[data-documento-icono]');
    const mensaje = recuadro.querySelector('[data-error-for]');

    if (miniatura.src) {
        URL.revokeObjectURL(miniatura.src);
        miniatura.removeAttribute('src');
    }

    vacio.hidden = archivo !== null;
    elegido.hidden = archivo === null;

    if (archivo) {
        recuadro.querySelector('[data-documento-nombre]').textContent = archivo.name;
        recuadro.querySelector('[data-documento-tamano]').textContent = tamano(archivo.size);

        const esFoto = archivo.type.startsWith('image/');
        miniatura.hidden = !esFoto;
        icono.classList.toggle('hidden', esFoto);

        if (esFoto) {
            miniatura.src = URL.createObjectURL(archivo);
        }
    }

    mensaje.textContent = error ?? '';
    mensaje.hidden = error === null;
    if (error) {
        input.setAttribute('aria-invalid', 'true');
    } else {
        input.removeAttribute('aria-invalid');
    }
}

/** 2048000 → "2 MB"; 350000 → "342 KB". */
function tamano(bytes) {
    const kb = bytes / 1024;

    if (kb < 1024) {
        return `${Math.max(1, Math.round(kb))} KB`;
    }

    return `${(kb / 1024).toLocaleString('es-AR', { maximumFractionDigits: 1 })} MB`;
}

/** ['jpg', 'jpeg', 'png', 'pdf'] → "PDF, JPG o PNG". */
function formatosLegibles(extensiones) {
    const nombres = [...new Set(extensiones.map((e) => (e === 'jpeg' ? 'jpg' : e).toUpperCase()))]
        .sort((a, b) => (a === 'PDF' ? -1 : b === 'PDF' ? 1 : 0));

    return nombres.length > 1 ? `${nombres.slice(0, -1).join(', ')} o ${nombres.at(-1)}` : nombres[0];
}
