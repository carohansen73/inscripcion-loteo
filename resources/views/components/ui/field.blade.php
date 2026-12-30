{{--
    Un campo de formulario: etiqueta + control (slot) + lugar para el error.
    `name` es el nombre del campo: el JavaScript (resources/js/lib/form.js) muestra el error
    del servidor en el <p data-error-for="{name}">.
--}}
@props([
    'name',
    'label',
    'required' => false,
    'hint' => null,
])

@php
    // Error que mandó el servidor: "integrantes[0][dni]" se busca como "integrantes.0.dni".
    $error = isset($errors) ? $errors->first(str_replace(['][', '[', ']'], ['.', '.', ''], $name)) : '';
@endphp

<div {{ $attributes }}>
    <label for="{{ $name }}" class="block text-sm font-medium text-slate-700 mb-1">
        {{ $label }}@if ($required)<span class="text-brand" aria-hidden="true"> *</span>@endif
    </label>

    {{ $slot }}

    @if ($hint)
        <p id="{{ $name }}-hint" class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif

    <p data-error-for="{{ $name }}" id="{{ $name }}-error" class="mt-1 text-xs text-red-600" @if ($error === '') hidden @endif>{{ $error }}</p>
</div>
