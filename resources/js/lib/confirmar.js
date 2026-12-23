/**
 * Pide confirmación antes de enviar los formularios que tengan `data-confirmar="¿Seguro...?"`.
 * Se usa, por ejemplo, en "Darme de baja". Si la persona cancela, el formulario no se envía.
 */
export function activarConfirmaciones() {
    document.querySelectorAll('form[data-confirmar]').forEach((formulario) => {
        formulario.addEventListener('submit', (evento) => {
            if (!window.confirm(formulario.dataset.confirmar)) {
                evento.preventDefault();
            }
        });
    });
}
