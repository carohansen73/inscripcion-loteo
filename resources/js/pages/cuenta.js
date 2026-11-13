/**
 * Pantalla "Mi cuenta de cobro": muestra solo los datos del titular que faltan y guarda la cuenta
 * (con la imagen del CBU) sin recargar la página.
 *
 * Habla con la API:  POST  /api/payment-account   (ver routes/api.php)
 * La pantalla es resources/views/student/account/edit.blade.php, que pasa las URLs por data-*.
 */
import { http } from '../lib/http.js';
import { clearErrors, hideMessage, setBusy, showErrors, showMessage } from '../lib/form.js';

const formulario = document.getElementById('cuenta-form');

if (formulario) {
    iniciarCuenta(formulario);
}

function iniciarCuenta(formulario) {
    const urlApi = formulario.dataset.apiUrl;
    const urlSiguiente = formulario.dataset.urlSiguiente;

    const selectorTitular = formulario.elements.holder;
    const bloqueDatos = formulario.querySelector('[data-datos-titular]');
    const campos = [...formulario.querySelectorAll('[data-campo]')];

    selectorTitular.addEventListener('change', mostrarDatosQueFaltan);
    mostrarDatosQueFaltan();

    // El botón es de tipo submit: así Enter dentro de un campo también guarda.
    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();
        guardar();
    });

    /**
     * Cada opción del desplegable dice (data-faltan) qué datos le faltan a esa persona. Se muestran solo
     * esos; los demás quedan deshabilitados, así no viajan al servidor.
     */
    function mostrarDatosQueFaltan() {
        const opcion = selectorTitular.selectedOptions[0];
        const faltan = (opcion?.dataset.faltan ?? '').split(',').filter(Boolean);

        campos.forEach((campo) => {
            const hayQuePedirlo = faltan.includes(campo.dataset.campo);

            campo.hidden = !hayQuePedirlo;
            campo.querySelector('input').disabled = !hayQuePedirlo;
        });

        bloqueDatos.hidden = faltan.length === 0;
    }

    /** Manda la cuenta; si sale bien vuelve a Mi panel, donde se muestra el aviso. */
    async function guardar() {
        clearErrors(formulario);
        hideMessage(formulario);
        setBusy(formulario, true);

        try {
            // FormData toma los campos habilitados y el archivo elegido.
            await http.upload(urlApi, new FormData(formulario));
        } catch (error) {
            setBusy(formulario, false);

            if (error.isValidationError?.()) {
                showErrors(formulario, error.errors);
            }

            showMessage(formulario, error.message, 'error');

            return;
        }

        window.location.assign(urlSiguiente);
    }
}
