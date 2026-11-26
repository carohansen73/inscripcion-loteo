{{--
    Título de una tarjeta de la ficha de inscripción del panel de administración: un círculo con el número de la
    sección y al lado el título, para que se note dónde empieza cada una.
    Uso:  @php($n++)<x-admin.titulo-de-seccion id="alumno" :numero="$n">Alumno</x-admin.titulo-de-seccion>
    El número lo lleva la vista (`$n`, que se suma con `@php($n++)` antes de cada título; no usar `++$n` adentro de la etiqueta porque Blade la evalúa dos veces): como hay tarjetas que a veces no aparecen, siempre quedan seguidas (1, 2, 3...).
    Para otro margen de abajo, pasar `class="mb-1"` (por defecto `mb-4`).
    Color del círculo: acá mismo (bg-brand-strong).
--}}
@props(['id', 'numero'])

<div {{ $attributes->class(['flex items-center gap-3', 'mb-4' => ! $attributes->has('class')]) }}>
    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-brand-strong text-sm font-semibold text-white" aria-hidden="true">{{ $numero }}</span>
    <h2 id="{{ $id }}" class="text-base font-semibold text-slate-800">{{ $slot }}</h2>
</div>
