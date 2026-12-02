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
        'telefono' => env('BECAS_TELEFONO', '02983-439283'),
        'whatsapp' => env('BECAS_WHATSAPP', '2983-645649'),
        'horario' => env('BECAS_HORARIO', 'Lunes a viernes de 7 a 14 hs'),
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

    /*
    |--------------------------------------------------------------------------
    | Aspecto de las tarjetas según el estado de la inscripción
    |--------------------------------------------------------------------------
    |
    | Una fila por estado y, en cada una, una clave por cada "pieza" de la tarjeta que cambia con el estado.
    | `sin_iniciar` es cuando todavía no hay inscripción (o seguimiento).
    |
    | Piezas de hoy:
    |   borde   → color del borde izquierdo de la tarjeta.
    |   boton   → colores del botón de la tarjeta (el mismo color del borde; en los claros, texto oscuro para que se lea).
    |             El botón deshabilitado se ve más clarito solo.
    |   header  → fondo y texto del encabezado (en cada estado: el color del borde en -50 para el fondo y en -800 para el texto).
    |   ilustracion → clases de Tailwind para el dibujo SVG de la tarjeta (hoy: en "sin iniciar", más gris y apagado).
    |   icono   → ícono del encabezado (nombre de un archivo de resources/views/components/icons/).
    |   icono_caja → si tiene clases (ej. `bg-slate-100 text-slate-500`), el ícono va chico dentro de un círculo con
    |               esos colores; vacío, va solo, grande y con el color del texto del header.
    |   titulo  → título del encabezado (el estado, como lo lee el alumno).
    |   detalle → línea corta debajo del título.
    |   observacion → borde y fondo del cuadro con la observación de la Oficina de Becas.
    |   observacion_titulo → color del texto "Observación de la Oficina de Becas" de ese cuadro.
    |
    | - Para cambiar un color o un texto: cambiar el valor de esa pieza en ese estado.
    | - Para sumar una pieza nueva (el botón, por ejemplo): agregar la clave en TODAS las filas y usarla en
    |   resources/views/components/ui/scholarship-card.blade.php como `$aspecto['la_clave']`.
    | - Escribir las clases de Tailwind COMPLETAS (`bg-sky-50`, nunca `bg-'.$color.'-50`): Tailwind solo genera las
    |   que encuentra escritas. Después de cambiarlas: `npm run build`.
    |
    */

    'aspecto_por_estado' => [
        'sin_iniciar' => [
            'borde' => 'border-slate-200 ring-slate-200',
            'boton' => 'bg-brand text-white hover:bg-brand-light',
            'header' => 'bg-slate-50 text-slate-800',
            'ilustracion' => 'grayscale-[60%] opacity-80',
            'icono' => 'circulo-punteado',
            'icono_caja' => 'bg-slate-100 text-slate-500',
            'titulo' => 'Sin iniciar',
            'detalle' => 'Todavía no empezaste',
            'observacion' => 'border-slate-200 bg-white',
            'observacion_titulo' => 'text-slate-500',
        ],
        'borrador' => [
            'borde' => 'border-slate-200 ring-slate-200',
            'boton' => 'bg-slate-200 text-slate-800 hover:bg-slate-300',
            'header' => 'bg-slate-50 text-slate-800',
            'ilustracion' => '',
            'icono' => 'pencil-square',
            'icono_caja' => '',
            'titulo' => 'Borrador',
            'detalle' => 'Iniciada · falta completar datos',
            'observacion' => 'border-slate-200 bg-white',
            'observacion_titulo' => 'text-slate-500',
        ],
        'en_revision' => [
            'borde' => 'border-sky-200 ring-sky-200',
            'boton' => 'bg-sky-200 text-sky-900 hover:bg-sky-300',
            'header' => 'bg-sky-50 text-sky-800',
            'ilustracion' => '',
            'icono' => 'clock',
            'icono_caja' => '',
            'titulo' => 'Pendiente de revisión',
            'detalle' => 'Enviada · la estamos revisando',
            'observacion' => 'border-slate-200 bg-white',
            'observacion_titulo' => 'text-slate-500',
        ],
        'incompleta' => [
            'borde' => 'border-orange-500 ring-orange-200',
            'boton' => 'bg-orange-500 text-white hover:bg-orange-600',
            'header' => 'bg-orange-500 text-white',
            'ilustracion' => '',
            'icono' => 'triangulo-alerta',
            'icono_caja' => 'bg-orange-100 text-orange-600',
            'titulo' => 'Incompleta',
            'detalle' => 'Revisada · hay que corregir algo',
            'observacion' => 'border-orange-200 bg-orange-50',
            'observacion_titulo' => 'text-orange-600',
        ],
        'aprobada' => [
            'borde' => 'border-emerald-500 ring-emerald-200',
            'boton' => 'bg-emerald-500 text-white hover:bg-emerald-600',
            'header' => 'bg-emerald-50 text-emerald-600',
            'ilustracion' => '',
            'icono' => 'check-circle',
            'icono_caja' => '',
            'titulo' => 'Aprobada',
            'detalle' => 'Revisada · ya está aprobada',
            'observacion' => 'border-slate-200 bg-white',
            'observacion_titulo' => 'text-slate-500',
        ],
        'rechazada' => [
            'borde' => 'border-rose-200 ring-rose-200',
            'boton' => 'bg-rose-200 text-rose-900 hover:bg-rose-300',
            'header' => 'bg-rose-50 text-rose-800',
            'ilustracion' => '',
            'icono' => 'x-circle',
            'icono_caja' => '',
            'titulo' => 'Rechazada',
            'detalle' => 'Revisada · no fue aprobada',
            'observacion' => 'border-slate-200 bg-white',
            'observacion_titulo' => 'text-slate-500',
        ],
        'retirada' => [
            'borde' => 'border-slate-200 ring-slate-200',
            'boton' => 'bg-slate-200 text-slate-800 hover:bg-slate-300',
            'header' => 'bg-slate-50 text-slate-800',
            'ilustracion' => '',
            'icono' => 'arrow-uturn-left',
            'icono_caja' => '',
            'titulo' => 'Retirada',
            'detalle' => 'Te diste de baja · podés volver a inscribirte',
            'observacion' => 'border-slate-200 bg-white',
            'observacion_titulo' => 'text-slate-500',
        ],
    ],

    // Ícono de cada paso del formulario (barra de progreso): clave del paso => archivo de resources/views/components/icons/.
    // Los pasos están en AppServicesPasosService. Un paso sin ícono acá usa `circulo-punteado`.
    'iconos_de_pasos' => [
        'identidad' => 'usuario',
        'estudios' => 'academic-cap',
        'madre' => 'usuarios',
        'padre' => 'usuarios',
        'progenitor' => 'usuarios',
        'extra' => 'informacion',
        'revisar' => 'check-circle',
    ],

    // Cuántos caracteres de la observación de la Oficina de Becas se ven en la tarjeta cuando el botón lleva al
    // formulario (ahí se lee completa). Si no hay formulario adonde ir, se muestra entera.
    'observacion_en_tarjeta' => 80,

    'cards' => [
        'study' => [
            'tone' => 'brand',
            'tag' => 'Universitarios / Terciarios',
            'title' => 'Beca estudio',
            'description' => 'Apoyo económico para estudios superiores',
        ],
        'transport' => [
            'tone' => 'accent',
            'tag' => 'Todos los niveles',
            'title' => 'Beca transporte',
            'description' => 'Subsidio para movilidad al establecimiento',
        ],
        'follow_up' => [
            'tone' => 'neutral',
            'tag' => 'Becarios de estudio',
            'title' => 'Seguimiento académico',
            'description' => 'Control de rendimiento y continuidad',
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
