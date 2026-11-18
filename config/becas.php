<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Edad de mayoría
    |--------------------------------------------------------------------------
    |
    | Por debajo de esta edad, la beca de Transporte pide los datos de un
    | madre o padre (o tutora o tutor). Ver App\Enums\ScholarshipType.
    |
    */

    'majority_age' => 18,

    /*
    |--------------------------------------------------------------------------
    | Textos de los mails
    |--------------------------------------------------------------------------
    |
    | Los usan la cabecera y el pie de todos los mails (resources/views/vendor/mail).
    |
    */

    'mails' => [
        'nombre' => 'Becas Municipales',
        'organismo' => 'Municipalidad de Tres Arroyos',
        'firma' => 'Oficina de Becas',
        // El mail de la oficina: recibe el formulario de contacto y es el que se le muestra al alumno para escribir
        // cuando algo no se puede resolver solo (home, aviso del registro). Se cambia en un solo lugar: BECAS_MAIL_CONTACTO del .env.
        'contacto' => env('BECAS_MAIL_CONTACTO', 'becas@tresarroyos.gov.ar'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Datos de contacto de la home
    |--------------------------------------------------------------------------
    |
    | Lo que se muestra en la sección "¿Necesitás ayuda?" (resources/views/components/contact-form.blade.php).
    | Se cambian en el .env: BECAS_TELEFONO, BECAS_WHATSAPP y BECAS_HORARIO. El mail es `mails.contacto` (de arriba).
    | Si un dato queda vacío en el .env, esa línea no se muestra.
    |
    */

    'datos_de_contacto' => [
        'telefono' => env('BECAS_TELEFONO', '2983-555555'),
        'whatsapp' => env('BECAS_WHATSAPP', '2983-555555'),
        'horario' => env('BECAS_HORARIO', 'Lunes a viernes de 9 a 17 hs'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Documentos subidos
    |--------------------------------------------------------------------------
    |
    | Los archivos van a un disco privado (nunca públicos) con nombre al azar.
    | El tope de los PDF sale de cada tipo de documento (document_types.max_kb,
    | 5 MB por defecto). Las fotos se aceptan hasta `foto_max_kb` y se achican al
    | guardar para no llenar el servidor: lado mayor `foto_lado_max` px, JPEG con
    | `foto_calidad`, sin los datos EXIF (ubicación, cámara, etc.).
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

    /*
    |--------------------------------------------------------------------------
    | Cuenta de cobro
    |--------------------------------------------------------------------------
    |
    | La cuenta se carga después de que la beca se aprueba y es una sola por inscripción: sirve para todas
    | las becas aprobadas. `prefijo_cbu`: las cuentas tienen que ser del Banco Provincia (App\Rules\Cbu).
    | La imagen del CBU es una captura del home banking o de Cuenta DNI para poder chequear el número si
    | falla un pago: se achica menos que las fotos de los documentos (`imagen_lado_max`, en píxeles) para
    | que los dígitos se sigan leyendo bien.
    |
    */

    'cuenta' => [
        'prefijo_cbu' => '014',
        'imagen_lado_max' => 2400,
    ],

    /*
    |--------------------------------------------------------------------------
    | Tarjetas de la home y de "Mi panel"
    |--------------------------------------------------------------------------
    |
    | Cómo se muestra cada trámite. La clave es el `code` de la beca; `follow_up`
    | es el seguimiento de mitad de año (una etapa de Estudio, no una beca).
    | Colores disponibles (tone): brand, accent, neutral.
    |
    */

    'cards' => [
        'study' => [
            'tone' => 'brand',
            'image' => 'estudio.png',
            'tag' => 'Universitarios / Terciarios',
            'title' => 'Beca estudio',
            'description' => 'Apoyo económico para estudios superiores',
            'icon' => 'academic-cap',
        ],
        'transport' => [
            'tone' => 'accent',
            'image' => 'transporte.png',
            'tag' => 'Todos los niveles',
            'title' => 'Beca transporte',
            'description' => 'Subsidio para movilidad al establecimiento',
            'icon' => 'truck',
        ],
        'follow_up' => [
            'tone' => 'neutral',
            'image' => 'seguimiento.png',
            'tag' => 'Becarios de estudio',
            'title' => 'Seguimiento académico',
            'description' => 'Control de rendimiento y continuidad',
            'icon' => 'clipboard-check',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Usuarios de desarrollo
    |--------------------------------------------------------------------------
    |
    | Los usa `Database\Seeders\UsuariosDeDesarrolloSeeder` (solo en local) para tener un admin y un
    | superadmin con los que probar el panel. El email y la clave salen del .env (SEED_ADMIN_EMAIL,
    | SEED_ADMIN_PASSWORD, SEED_SUPERADMIN_EMAIL, SEED_SUPERADMIN_PASSWORD): nunca se escriben acá.
    | El DNI es de relleno (no es de nadie). Si falta el email o la clave, ese usuario no se crea.
    |
    */

    'usuarios_de_desarrollo' => [
        'admin' => [
            'email' => env('SEED_ADMIN_EMAIL'),
            'password' => env('SEED_ADMIN_PASSWORD'),
            'dni' => '10000001',
            'nombre' => 'Admin',
        ],
        'superadmin' => [
            'email' => env('SEED_SUPERADMIN_EMAIL'),
            'password' => env('SEED_SUPERADMIN_PASSWORD'),
            'dni' => '10000002',
            'nombre' => 'Superadmin',
        ],
    ],

];
