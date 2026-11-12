{{--
    Un dato con su etiqueta, para las fichas del panel de administración (se usa dentro de un <dl>).
    Uso:  <x-admin.dato etiqueta="DNI">{{ $persona->document_number }}</x-admin.dato>
    Si no hay nada que mostrar, imprime un guion.
--}}
@props(['etiqueta'])

<div>
    <dt class="text-xs font-medium text-slate-500">{{ $etiqueta }}</dt>
    <dd class="mt-0.5 text-sm text-slate-800">{{ trim((string) $slot) === '' ? '—' : $slot }}</dd>
</div>
