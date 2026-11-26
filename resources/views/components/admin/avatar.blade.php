{{--
    Avatar redondo con las iniciales de una persona (primera letra del nombre y del apellido).
    Uso:  <x-admin.avatar :persona="$alumno" />      Tamaño: `class="h-16 w-16 text-xl"` (por defecto 56 px).
    Sin nombre cargado muestra un signo de pregunta.
--}}
@props(['persona'])

@php
    $iniciales = mb_strtoupper(mb_substr((string) $persona?->first_name, 0, 1).mb_substr((string) $persona?->last_name, 0, 1));
@endphp

<span {{ $attributes->class(['grid h-14 w-14 shrink-0 place-items-center rounded-full bg-gradient-to-br from-brand-strong to-brand-light text-lg font-semibold text-white'])->merge(['aria-hidden' => 'true']) }}>{{ $iniciales !== '' ? $iniciales : '?' }}</span>
