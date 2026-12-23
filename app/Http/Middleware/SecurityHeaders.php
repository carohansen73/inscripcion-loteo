<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad que se agregan a todas las respuestas del sitio.
 *
 *  - No se puede mostrar el sitio dentro de otra página (evita que lo disfracen para engañar con clics): `frame-ancestors`.
 *  - El navegador no adivina el tipo de un archivo (`nosniff`): un archivo subido nunca se toma por una página.
 *  - Los formularios solo se envían a este mismo sitio, y no se aceptan plugins ni `<base>` ajenos.
 *  - Al ir a otro sitio, el navegador no manda la dirección completa de la página (puede llevar un número de inscripción).
 *  - El sitio no usa la cámara, el micrófono ni la ubicación: se las prohíbe.
 *  - En HTTPS, el navegador no vuelve a abrir el sitio por HTTP (HSTS).
 *
 * No se agrega una política completa de scripts (`script-src`) porque las pantallas usan scripts dentro de la página
 * (por ejemplo, los avisos de confirmación). Si algún día se sacan, se puede cerrar acá.
 *
 * Dónde tocar: la lista de `CABECERAS`. Una cabecera que la respuesta ya trae no se pisa.
 */
class SecurityHeaders
{
    private const CABECERAS = [
        'X-Frame-Options' => 'SAMEORIGIN',
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        'Content-Security-Policy' => "frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'",
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);

        foreach (self::CABECERAS as $nombre => $valor) {
            if (! $respuesta->headers->has($nombre)) {
                $respuesta->headers->set($nombre, $valor);
            }
        }

        if ($request->isSecure() && ! $respuesta->headers->has('Strict-Transport-Security')) {
            $respuesta->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $respuesta;
    }
}
