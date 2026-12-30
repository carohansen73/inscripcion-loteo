{{--
    Título de la pestaña, descripción para los buscadores y vista previa al compartir el enlace (WhatsApp, Facebook).
    Va en el <head> de cada layout: <x-metadatos />.
    Dónde tocar:
      - Título de cada pantalla: la lista `$titulos` (nombre de la ruta => título).
      - Páginas que aparecen en Google: la lista `$publicas` (nombre de la ruta => descripción). Las demás llevan `noindex`.
      - Imagen de la vista previa: public/img/compartir.jpg (1200 x 630).
--}}
@php
    $sitio = config('loteo.mails.nombre');

    $titulos = [
        'login' => 'Ingresar',
        'register' => 'Registrarme',
        'password.request' => 'Recuperar clave',
        'password.reset' => 'Elegir clave nueva',
        'password.confirm' => 'Confirmar clave',
        'verification.notice' => 'Verificar email',
        'legales.privacidad' => 'Política de privacidad',
        'legales.terminos' => 'Términos y condiciones',
        'panel' => 'Mi inscripción',
        'inscripcion.*' => 'Mi inscripción',
        'profile.*' => 'Mi cuenta',
        'admin.inscripciones.*' => 'Inscripciones · Administración',
        'admin.ciudadanos.*' => 'Ciudadanos · Administración',
        'admin.personas.*' => 'Ciudadanos · Administración',
        'admin.formularios.*' => 'Formularios · Administración',
        'admin.*' => 'Administración',
    ];

    $publicas = [
        'home' => 'Inscribite al sorteo de lotes municipales de Tres Arroyos para construir tu vivienda única. Requisitos, documentación y solicitud online.',
        'register' => 'Creá tu cuenta para inscribirte al sorteo de lotes municipales de Tres Arroyos.',
        'login' => 'Ingresá para completar tu inscripción al sorteo de lotes o ver en qué estado está.',
    ] + (config('loteo.legales_aprobados') ? [
        'legales.privacidad' => 'Qué datos personales pide la inscripción a Mi Lote – Mi Casa, para qué se usan y cómo pedir que se corrijan.',
        'legales.terminos' => 'Condiciones de uso del sitio de inscripción a Mi Lote – Mi Casa, Municipalidad de Tres Arroyos.',
    ] : []);

    $titulo = collect($titulos)->first(fn ($texto, $ruta) => request()->routeIs($ruta));
    $titulo = $titulo ? "{$titulo} | {$sitio}" : "{$sitio} | ".config('loteo.mails.organismo');
    $descripcion = $publicas[request()->route()?->getName()] ?? null;
@endphp

<title>{{ $titulo }}</title>
@if ($descripcion)
    <meta name="description" content="{{ $descripcion }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="es_AR">
    <meta property="og:site_name" content="{{ $sitio }}">
    <meta property="og:title" content="{{ $titulo }}">
    <meta property="og:description" content="{{ $descripcion }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('img/compartir.jpg') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Plaza San Martín de Tres Arroyos">
    <meta name="twitter:card" content="summary_large_image">
@else
    <meta name="robots" content="noindex">
@endif
