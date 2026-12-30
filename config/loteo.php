<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Reglas de la inscripción (pliego, punto 3)
    |--------------------------------------------------------------------------
    |
    | `edad_minima` y `edad_maxima`: edad al presentar la solicitud (punto 3.1).
    | `grupo_familiar_obligatorio`: el pliego dice "en caso de corresponder", así que por defecto no lo es.
    | Es el único lugar donde se activa esta regla.
    |
    */

    'edad_minima' => 18,
    'edad_maxima' => 65,
    'grupo_familiar_obligatorio' => env('LOTEO_GRUPO_FAMILIAR_OBLIGATORIO', false),
    'mayoria_de_edad' => 18,

    /*
    |--------------------------------------------------------------------------
    | Textos de los mails
    |--------------------------------------------------------------------------
    |
    | Los usan la cabecera y el pie de todos los mails (resources/views/vendor/mail).
    | El mail de contacto se cambia con LOTEO_MAIL_CONTACTO en el .env.
    |
    */

    'mails' => [
        'nombre' => 'Mi Lote – Mi Casa',
        'organismo' => 'Municipalidad de Tres Arroyos',
        'firma' => 'Oficina de Desarrollo Territorial',
        'contacto' => env('LOTEO_MAIL_CONTACTO', 'desarrolloterritorial@tresarroyos.gov.ar'),
        // Tope de mails por minuto en los avisos de apertura y cierre, que van a todos los ciudadanos.
        'por_minuto' => (int) env('LOTEO_MAILS_POR_MINUTO', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Páginas legales
    |--------------------------------------------------------------------------
    |
    | Privacidad y términos (resources/views/legales). En false muestran el aviso de "borrador" y no aparecen en los
    | buscadores. Pasar a true cuando Legales apruebe los textos.
    |
    */

    'legales_aprobados' => (bool) env('LOTEO_LEGALES_APROBADOS', false),

    /*
    |--------------------------------------------------------------------------
    | Datos de contacto
    |--------------------------------------------------------------------------
    |
    | Se cambian en el .env. Si un dato queda vacío, esa línea no se muestra.
    |
    */

    'datos_de_contacto' => [
        'direccion' => 'Castelli 625, Tres Arroyos',
        'whatsapp' => env('LOTEO_WHATSAPP', '2983-457096'),
        'horario' => env('LOTEO_HORARIO', 'Lunes a viernes de 7:30 a 13 hs'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Documentos subidos
    |--------------------------------------------------------------------------
    |
    | Los archivos van a un disco privado (nunca públicos) con nombre al azar. El tope de los PDF sale de cada tipo
    | de documento (tipos_documento.max_kb, 5 MB por defecto). Las fotos se aceptan hasta `foto_max_kb` y se achican
    | al guardar: lado mayor `foto_lado_max` px, JPEG con `foto_calidad`, sin datos EXIF.
    |
    */

    'documentos' => [
        'disco' => env('DOCUMENTOS_DISCO', 'local'),
        'carpeta' => 'documentos',
        'foto_max_kb' => 10240,
        'foto_lado_max' => 1600,
        'foto_calidad' => 82,
        // Tope de píxeles para decodificar una foto sin quedarse sin memoria (50 megapíxeles).
        'foto_max_pixeles' => 50_000_000,
    ],

];
