/**
 * Paso "Revisar y enviar": abre y cierra la ventana del pliego.
 * HTML: ciudadano/inscripcion/revisar.blade.php.
 */
const ventana = document.querySelector('[data-pliego]');

if (ventana) {
    document.querySelector('[data-pliego-abrir]').addEventListener('click', () => ventana.showModal());

    // Se cierra con el botón, tocando fuera de la ventana o con Escape (esto último ya lo hace <dialog>).
    ventana.addEventListener('click', (evento) => {
        if (evento.target === ventana || evento.target.closest('[data-pliego-cerrar]')) {
            ventana.close();
        }
    });
}
