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

/** Botones "+ Agregar otro ingreso" y "Quitar ingreso" de un formulario con una sola lista. */
export function activarIngresos(formulario) {
    formulario.querySelector('[data-agregar-ingreso]').addEventListener('click', () => {
        agregarIngreso(formulario).querySelector('select').focus();
    });

    formulario.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-quitar-ingreso]');

        if (boton) {
            boton.closest('[data-ingreso]').remove();
            numerarIngresos(formulario);
        }
    });
}

/** El servidor responde "ingresos.1.tipo" (posición): se cambia por el name de ese campo. El resto queda igual. */
export function erroresDeIngresos(formulario, errores) {
    const bloques = bloquesDeIngreso(formulario);

    return Object.fromEntries(
        Object.entries(errores).map(([clave, mensajes]) => {
            const [campo, posicion, campoIngreso] = clave.split('.');

            return [campo === 'ingresos' && campoIngreso ? controlDeIngreso(bloques[posicion], campoIngreso).name : clave, mensajes];
        }),
    );
}
