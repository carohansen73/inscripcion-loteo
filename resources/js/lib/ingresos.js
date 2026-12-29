/**
 * Lista de ingresos de una persona (components/inscripcion/ingreso.blade.php). La usan "Grupo familiar" e "Ingresos".
 *
 * `contenedor` es el elemento que tiene [data-lista-ingresos] y [data-plantilla-ingreso].
 */
const CAMPOS = ['tipo', 'monto_mensual', 'antiguedad_meses'];

/** El control de un ingreso, por su nombre de campo (name="ingresos[0][tipo]" → "tipo"). */
export function controlDeIngreso(bloque, campo) {
    return bloque.querySelector(`[name$="[${campo}]"]`);
}

export function bloquesDeIngreso(contenedor) {
    return [...contenedor.querySelectorAll('[data-ingreso]')];
}

/** Agrega un bloque vacío, o con los datos de un ingreso guardado. */
export function agregarIngreso(contenedor, ingreso = null) {
    const lista = contenedor.querySelector('[data-lista-ingresos]');
    const numero = Number(contenedor.dataset.proximoIngreso ?? 0);
    contenedor.dataset.proximoIngreso = numero + 1;

    lista.insertAdjacentHTML('beforeend', contenedor.querySelector('[data-plantilla-ingreso]').innerHTML.replaceAll('__j__', numero));
    const bloque = lista.lastElementChild;

    if (ingreso) {
        CAMPOS.forEach((campo) => (controlDeIngreso(bloque, campo).value = ingreso[campo] ?? ''));
    }

    numerarIngresos(contenedor);

    return bloque;
}

export function numerarIngresos(contenedor) {
    bloquesDeIngreso(contenedor).forEach((bloque, i) => (bloque.querySelector('[data-titulo-ingreso]').textContent = `Ingreso ${i + 1}`));
}

/** Lo cargado, como lo espera la API. */
export function leerIngresos(contenedor) {
    return bloquesDeIngreso(contenedor).map((bloque) =>
        Object.fromEntries(CAMPOS.map((campo) => [campo, controlDeIngreso(bloque, campo).value])),
    );
}
