<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/** Lo que leen los buscadores. Sale de acá, y no de archivos fijos, porque lleva la dirección del sitio (APP_URL). */
class BuscadoresController extends Controller
{
    public function robots(): Response
    {
        $lineas = ['User-agent: *', 'Disallow: /admin', 'Disallow: /panel', 'Disallow: /inscripcion/', 'Disallow: /profile', '', 'Sitemap: '.route('sitemap')];

        return response(implode("\n", $lineas)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        // Las páginas legales entran cuando dejan de ser un borrador.
        $rutas = ['home', 'register', 'login', ...(config('loteo.legales_aprobados') ? ['legales.privacidad', 'legales.terminos'] : [])];

        $urls = implode('', array_map(fn (string $ruta) => '<url><loc>'.e(route($ruta)).'</loc></url>', $rutas));

        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$urls.'</urlset>', 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
