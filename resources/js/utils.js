export function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]').getAttribute('content');
}

/** ---------------------------------------------------------------------------------------------
 *  Manejo de pasos en el wizard
 *  --------------------------------------------------------------------------------------------- */


export function goToStep (step) {
    window.location.href = `/inscripciones/${INSCRIPTION_ID}/paso/${step}`;
}

/** ---------------------------------------------------------------------------------------------
 *  Mostrar errores de carga d datos en el form
 *  --------------------------------------------------------------------------------------------- */

// Mostrar errores de validación de datos en el form
export function showErrors(errors) {

    if (!errors) return;

    // limpiar errores previos
    document.querySelectorAll('[id^="error-"]').forEach(el => el.textContent = '');

    // recorrer errores y mostrarlos debajo del input
    Object.keys(errors).forEach(field => {
        const errorElement = document.getElementById(`error-${field}`);

        if (errorElement) {
            errorElement.textContent = errors[field][0]; // primer error
        }
    });
}

// Error de red
export function showNetworkError(message = 'Ocurrió un error. Por favor intentá de nuevo.') {
    // Buscás o creás un div de error global
    let errorDiv = document.getElementById('networkError');
    if (!errorDiv) {
        errorDiv = document.createElement('div');
        errorDiv.id = 'networkError';
        errorDiv.className = 'fixed top-4 right-4 bg-red-600 text-white px-4 py-3 rounded shadow z-50';
        document.body.appendChild(errorDiv);
    }
    errorDiv.textContent = message;
    errorDiv.classList.remove('hidden');
    setTimeout(() => errorDiv.classList.add('hidden'), 4000);
}

/** ---------------------------------------------------------------------------------------------
 *  Modal exito
 *  --------------------------------------------------------------------------------------------- */

export function openSuccessModal(message = 'operación realizada correctamente') {
    const modal = document.getElementById('successModal');
        const text = document.getElementById('successMessage');

    text.textContent = message;
    modal.classList.remove('hidden');
    modal.classList.add('flex');

    setTimeout(() => {
        closeSuccessModal();
    }, 5000);
}

export function closeSuccessModal() {
    const modal = document.getElementById('successModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
};


/* en lugar de mostarr el modal de exito puedo modificar el texto del boton guardar!*/

export function showSuccessInBtn(message, onDone) {
    const btn = document.querySelector('[type="submit"]');
    const original = btn.textContent;
    btn.textContent = '✓ ' + message;
    btn.disabled = true;
    setTimeout(() => {
        btn.textContent = original;
        btn.disabled = false;
        if (onDone) onDone();
    }, 900);
}

