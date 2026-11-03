{{--
    Botones al pie de cada paso, dentro de su formulario. Los maneja el JS de la pantalla con
    resources/js/lib/form.js (cada botón dice qué hacer en data-action):
      - guardar-y-continuar: guarda y va a data-url-siguiente del formulario.
      - guardar-y-salir: guarda y va a data-url-salida del formulario.
--}}
<div class="flex flex-wrap gap-3">
    <x-ui.button type="submit" data-action="guardar-y-continuar">Guardar y continuar</x-ui.button>
    <x-ui.button type="button" variant="outline" data-action="guardar-y-salir">Guardar y salir</x-ui.button>
</div>
