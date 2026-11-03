/**
 * Ayudas para trabajar con los formularios de los pasos. No conocen ningún paso en particular:
 * se guían por convenciones del HTML.
 *
 *  - Cada control tiene `name` igual a la clave del JSON de la API.
 *  - El error de un campo se muestra en el elemento `[data-error-for="nombre"]` (lo pone x-ui.field).
 *  - El mensaje general de la pantalla va en `[data-form-message]`.
 *  - Los botones que guardan tienen `data-action="..."`.
 */

/**
 * Controles con nombre que se envían. Quedan afuera los deshabilitados (DNI y email son solo de
 * lectura) y los que están dentro de algo marcado con `data-no-enviar` (se guardan por otra API,
 * como la lista de hijos).
 */
function sendableControls(form) {
    return [...form.elements].filter(
        (control) => control.name && !control.disabled && !control.closest('[data-no-enviar]'),
    );
}

/** Carga el formulario con los valores del servidor (clave del JSON = `name` del control). */
export function fillForm(form, values) {
    Object.entries(values).forEach(([name, value]) => {
        const control = form.elements[name];

        if (control) {
            control.value = value ?? '';
        }
    });
}

/**
 * Lee los valores a enviar: { nombre: valor }. Lo vacío se manda como '' y el servidor lo trata como null.
 * Los fieldset con `data-form-body` tienen que estar habilitados, si no sus controles no se leen.
 */
export function readForm(form) {
    return Object.fromEntries(sendableControls(form).map((control) => [control.name, control.value]));
}

/** Habilita o bloquea los grupos de campos (`fieldset[data-form-body]`), p. ej. mientras se cargan los datos. */
export function setFormEnabled(form, enabled) {
    form.querySelectorAll('[data-form-body]').forEach((group) => {
        group.disabled = !enabled;
    });
}

/** Marca el formulario como "guardando": bloquea los botones para evitar dobles envíos. */
export function setBusy(form, busy) {
    form.setAttribute('aria-busy', String(busy));
    form.querySelectorAll('[data-action]').forEach((button) => {
        button.disabled = busy;
        button.classList.toggle('opacity-50', busy);
    });
}

/** Borra los errores de campo que haya en pantalla. */
export function clearErrors(form) {
    form.querySelectorAll('[data-error-for]').forEach((element) => {
        element.textContent = '';
        element.hidden = true;
    });

    form.querySelectorAll('[aria-invalid]').forEach((control) => {
        control.removeAttribute('aria-invalid');
        control.removeAttribute('aria-describedby');
    });
}

/**
 * Muestra los errores de validación que mandó el servidor ({ campo: ['mensaje', ...] })
 * y lleva el foco al primer campo con error.
 */
export function showErrors(form, errors) {
    let firstInvalid = null;

    Object.entries(errors).forEach(([name, messages]) => {
        const element = form.querySelector(`[data-error-for="${name}"]`);
        const control = form.elements[name];

        if (element) {
            element.textContent = messages[0];
            element.hidden = false;
        }

        if (control) {
            control.setAttribute('aria-invalid', 'true');
            control.setAttribute('aria-describedby', `${name}-error`);
            firstInvalid ??= control;
        }
    });

    firstInvalid?.focus();
}

const MESSAGE_CLASSES = {
    success: ['bg-indigo-50', 'text-indigo-700'],
    error: ['bg-red-50', 'text-red-700'],
};

/**
 * Muestra el mensaje general del formulario.
 *
 * @param {'success'|'error'} tone
 */
export function showMessage(form, text, tone) {
    const element = form.querySelector('[data-form-message]');

    if (!element) {
        return;
    }

    element.classList.remove(...Object.values(MESSAGE_CLASSES).flat());
    element.classList.add(...MESSAGE_CLASSES[tone]);
    element.textContent = text;
    element.hidden = false;
}

/** Oculta el mensaje general. */
export function hideMessage(form) {
    const element = form.querySelector('[data-form-message]');

    if (element) {
        element.hidden = true;
    }
}
