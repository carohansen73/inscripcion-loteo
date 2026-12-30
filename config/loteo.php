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
    // La constancia de alumno regular se pide desde esta edad (escolaridad obligatoria) hasta la mayoría de edad.
    'edad_escolar' => 4,

    // Documentos sin los que no se puede enviar. 'identidad' se pide a quien se inscribe, a cada integrante y al fiador.
    'obligatorios' => [
        'identidad' => ['dni_frente', 'dni_dorso'],
        'declaraciones' => [
            'ddjj_inmuebles', 'ddjj_planes_vivienda', 'ddjj_ingresos', 'ddjj_garante',
            'ddjj_domicilio', 'ddjj_construccion', 'ddjj_forma_de_pago',
        ],
    ],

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
    ],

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

        // Qué documentos admite cada persona y cuántos archivos de cada uno (código de `tipos_documento`).
        // Lo que no está en esta lista, el servidor lo rechaza.
        'por_persona' => [
            'solicitante' => [
                'dni_frente' => 1, 'dni_dorso' => 1, 'residencia' => 2,
                'certificacion_ingresos' => 1, 'planilla_testigos' => 1,
                'ddjj_inmuebles' => 1, 'ddjj_planes_vivienda' => 1, 'ddjj_ingresos' => 1, 'ddjj_garante' => 1,
                'ddjj_domicilio' => 1, 'ddjj_construccion' => 1, 'ddjj_forma_de_pago' => 1,
            ],
            'garante' => ['dni_frente' => 1, 'dni_dorso' => 1, 'certificacion_ingresos' => 1],
            'integrante' => [
                'dni_frente' => 1, 'dni_dorso' => 1, 'certificacion_ingresos' => 1, 'planilla_testigos' => 1,
                // Solo menores; alumno regular desde la edad escolar (lo controla Persona::admiteDocumento).
                'alumno_regular' => 1, 'ddjj_excepcion' => 1,
            ],
        ],
    ],

];
