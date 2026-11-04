{{--
    Botón al pie de cada paso, dentro de su formulario. Lo maneja el JS de la pantalla con
    resources/js/lib/form.js: guarda los datos y va a data-url-siguiente del formulario.
    Para salir sin guardar, la pantalla tiene el enlace "Volver a Mi panel" (components/inscripcion/marco).
--}}
<div class="flex flex-wrap gap-3">
    <x-ui.button type="submit" data-action="guardar-y-continuar">Guardar y continuar</x-ui.button>
</div>
