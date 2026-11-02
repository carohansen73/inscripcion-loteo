<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Edad de mayoría
    |--------------------------------------------------------------------------
    |
    | Por debajo de esta edad, la beca de Transporte pide los datos de un
    | progenitor o responsable. Ver App\Enums\ScholarshipType.
    |
    */

    'majority_age' => 18,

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

];
