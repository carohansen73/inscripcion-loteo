{{-- Campos del paso, compartidos por el formulario del ciudadano y el del panel. En el panel se pasa `inscripcion` para precargarlos. --}}
@props(['inscripcion' => null])

@php
    // Después de un error se vuelve a mostrar lo que se había escrito; si no, lo guardado.
    $guardados = $inscripcion?->integrantes->keyBy('id') ?? collect();
    $filas = session()->hasOldInput()
        ? collect(old('integrantes', []))->map(fn ($fila) => $guardados[$fila['id'] ?? 0] ?? null)
        : $guardados->values();
@endphp

<p data-sin-integrantes class="text-sm text-slate-500">Todavía no hay integrantes cargados.</p>

<div data-lista class="space-y-4">
    @foreach ($filas as $indice => $integrante)
        <x-inscripcion.integrante :indice="$indice" :integrante="$integrante" :inscripcion="$inscripcion" />
    @endforeach
</div>

<template data-plantilla>
    <x-inscripcion.integrante :inscripcion="$inscripcion" />
</template>

<x-ui.button type="button" variant="outline" data-agregar>+ Agregar integrante</x-ui.button>

<x-inscripcion.confirmar data-modal-quitar titulo="¿Quitar este integrante?">
    Se pierde lo que cargaste.
    <x-slot:accion data-confirmar-quitar>Sí, quitar</x-slot:accion>
</x-inscripcion.confirmar>
