/**
 * Cliente HTTP para hablar con la API (/api/...) desde nuestras pantallas.
 *
 * Usa la sesión del ciudadano (cookies) y el token CSRF, que Laravel deja en la cookie XSRF-TOKEN.
 * Las rutas están en routes/web.php.
 *
 * Uso:
 *     const { data } = await http.get('/api/inscripcion/datos');
 *     await http.put('/api/inscripcion/datos', { nombre: 'Ana' });
 *
 * Si el servidor responde con error, lanza un ApiError (ver más abajo).
 */

/** Mensajes para el ciudadano según el código HTTP, cuando el servidor no manda uno propio. */
const DEFAULT_MESSAGES = {
    0: 'No pudimos conectarnos. Revisá tu conexión e intentá de nuevo.',
    401: 'Tu sesión venció. Volvé a ingresar para continuar.',
    403: 'No tenés permiso para hacer esto.',
    404: 'No encontramos lo que buscabas.',
    413: 'El archivo pesa demasiado.',
    419: 'La página estuvo abierta mucho tiempo. Recargala e intentá de nuevo.',
    422: 'Revisá los datos marcados en el formulario.',
    429: 'Hiciste muchos intentos seguidos. Esperá un momento e intentá de nuevo.',
};

const GENERIC_ERROR_MESSAGE = 'Ocurrió un error inesperado. Intentá de nuevo en unos minutos.';

/**
 * Error de la API.
 *  - status: código HTTP (0 si no hubo conexión)
 *  - message: texto listo para mostrar al ciudadano
 *  - errors: errores de validación por campo, ej. { cuil: ['El CUIL no es válido.'] } (solo en 422)
 */
export class ApiError extends Error {
    constructor(status, message, errors = {}) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.errors = errors;
    }

    /** ¿Es un error de validación (campos mal cargados)? */
    isValidationError() {
        return this.status === 422;
    }
}

/** Token CSRF que Laravel guarda (codificado) en la cookie XSRF-TOKEN. */
function readXsrfToken() {
    const cookie = document.cookie.split('; ').find((item) => item.startsWith('XSRF-TOKEN='));

    return cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : '';
}

/** Lee el cuerpo como JSON; devuelve null si no hay cuerpo o no es JSON. */
async function readJson(response) {
    try {
        return await response.json();
    } catch {
        return null;
    }
}

/**
 * Hace el pedido y devuelve el JSON de la respuesta (null si no trae cuerpo).
 *
 * @param {string} method GET, PUT, POST o DELETE
 * @param {string} url Ruta de la API, ej. '/api/inscripcion/datos'
 * @param {object|FormData|null} body Datos a enviar: JSON, o FormData para subir archivos
 */
async function request(method, url, body = null) {
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-XSRF-TOKEN': readXsrfToken(),
    };

    // Con FormData el navegador pone solo el Content-Type (con el separador del archivo).
    const esArchivo = body instanceof FormData;

    if (body !== null && !esArchivo) {
        headers['Content-Type'] = 'application/json';
    }

    let response;

    try {
        response = await fetch(url, {
            method,
            headers,
            credentials: 'same-origin',
            body: body === null || esArchivo ? body ?? undefined : JSON.stringify(body),
        });
    } catch {
        throw new ApiError(0, DEFAULT_MESSAGES[0]);
    }

    const json = await readJson(response);

    if (!response.ok) {
        const message = response.status === 422
            ? DEFAULT_MESSAGES[422]
            // El 409 trae un aviso nuestro (ej. inscripción cerrada).
            : (response.status === 409 && json?.message) || (DEFAULT_MESSAGES[response.status] ?? GENERIC_ERROR_MESSAGE);

        throw new ApiError(response.status, message, json?.errors ?? {});
    }

    return json;
}

export const http = {
    get: (url) => request('GET', url),
    post: (url, body = {}) => request('POST', url, body),
    /** Sube archivos: `datos` es un FormData. */
    upload: (url, datos) => request('POST', url, datos),
    put: (url, body = {}) => request('PUT', url, body),
    delete: (url) => request('DELETE', url),
};
