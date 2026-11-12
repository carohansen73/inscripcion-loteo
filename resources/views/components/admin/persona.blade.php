{{--
    Ficha con los datos fijos de una persona (alumno, madre, padre, responsable o hijo).
    Uso:  <x-admin.persona :persona="$inscripcion->applicant" />
    Dónde tocar: agregar o sacar un <x-admin.dato> para cambiar qué datos se muestran.
--}}
@props(['persona'])

<dl class="grid gap-x-6 gap-y-3 sm:grid-cols-2 lg:grid-cols-3">
    <x-admin.dato etiqueta="Nombre">{{ $persona->full_name }}</x-admin.dato>
    <x-admin.dato etiqueta="DNI">{{ $persona->document_number }}</x-admin.dato>
    <x-admin.dato etiqueta="CUIL">{{ $persona->cuil }}</x-admin.dato>
    <x-admin.dato etiqueta="Nacimiento">{{ $persona->birth_date ? $persona->birth_date->format('d/m/Y').' ('.$persona->birth_date->age.' años)' : '' }}</x-admin.dato>
    <x-admin.dato etiqueta="Sexo">{{ $persona->sex?->label() }}</x-admin.dato>
    <x-admin.dato etiqueta="Estado civil">{{ $persona->marital_status?->label() }}</x-admin.dato>
    <x-admin.dato etiqueta="Teléfono">{{ $persona->phone }}</x-admin.dato>
    <x-admin.dato etiqueta="Email">{{ $persona->user?->email ?? $persona->email }}</x-admin.dato>
    <x-admin.dato etiqueta="Domicilio">{{ $persona->domicilio }}</x-admin.dato>
</dl>
