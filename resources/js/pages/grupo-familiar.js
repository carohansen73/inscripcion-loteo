/**
 * Paso "Grupo familiar": agrega y quita tarjetas de integrantes.
 * HTML: ciudadano/inscripcion/grupo-familiar.blade.php y components/inscripcion/integrante.blade.php.
 */
const formulario = document.querySelector('[data-grupo-familiar]');

if (formulario) {
    const lista = formulario.querySelector('[data-lista]');
    const plantilla = formulario.querySelector('[data-plantilla]');
    const ventana = formulario.querySelector('[data-modal-quitar]');
    const sinIntegrantes = formulario.querySelector('[data-sin-integrantes]');
    let proximo = Number(formulario.dataset.proximo ?? 0); // en el panel ya puede haber integrantes cargados
    let porQuitar = null; // la tarjeta que espera confirmación

    formulario.querySelector('[data-agregar]').addEventListener('click', () => {
        lista.querySelectorAll('[data-integrante]').forEach((tarjeta) => (tarjeta.open = false));
        const tarjeta = agregar();
        tarjeta.querySelector('select').focus();
    });

    lista.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-quitar]');

        // Los botones "Quitar" de los documentos no pasan por acá: este es el del integrante.
        if (!boton) {
            return;
        }

        const tarjeta = boton.closest('[data-integrante]');
        const tieneDatos = [...tarjeta.querySelectorAll('input, select')].some((c) => (c.type === 'checkbox' ? c.checked : c.value));

        if (tieneDatos) {
            porQuitar = tarjeta;
            ventana.showModal();
        } else {
            quitar(tarjeta);
        }
    });

    ventana.querySelector('[data-confirmar-quitar]').addEventListener('click', () => {
        ventana.close();
        quitar(porQuitar);
    });

    lista.addEventListener('change', (evento) => {
        const tarjeta = evento.target.closest('[data-integrante]');

        if (evento.target.matches('[data-tiene-ingresos]')) {
            const ingresos = tarjeta.querySelector('[data-ingresos]');
            ingresos.hidden = ingresos.disabled = !evento.target.checked;
        }

        resumir(tarjeta);
    });

    lista.querySelectorAll('[data-integrante]').forEach(resumir);

    if (formulario.dataset.obligatorio === '1' && !lista.querySelector('[data-integrante]')) {
        agregar();
    } else {
        numerar();
    }

    function agregar() {
        const html = plantilla.innerHTML.replaceAll('__i__', proximo++);
        lista.insertAdjacentHTML('beforeend', html);
        numerar();

        return lista.lastElementChild;
    }

    function quitar(tarjeta) {
        tarjeta.remove();
        numerar();
    }

    function numerar() {
        const tarjetas = lista.querySelectorAll('[data-integrante]');

        tarjetas.forEach((tarjeta, i) => (tarjeta.querySelector('[data-titulo]').textContent = `Integrante ${i + 1}`));
        sinIntegrantes.hidden = tarjetas.length > 0;
    }

    /** Nombre y vínculo en el encabezado, para reconocer la tarjeta plegada. */
    function resumir(tarjeta) {
        const vinculo = tarjeta.querySelector('[data-vinculo]');
        const nombre = ['nombre', 'apellido']
            .map((campo) => tarjeta.querySelector(`[name$="[${campo}]"]`).value.trim())
            .join(' ')
            .trim();
        const partes = [nombre, vinculo.value && vinculo.selectedOptions[0].text].filter(Boolean);

        tarjeta.querySelector('[data-resumen]').textContent = partes.join(' · ');
    }
}
