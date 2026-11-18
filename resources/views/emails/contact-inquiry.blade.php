<x-mail::message>
# Nueva consulta de becas

<x-mail::table>
| | |
|:--|:--|
| **Nombre** | {{ $nombreSeguro }} |
| **Email** | {{ $emailSeguro }} |
| **Teléfono (WhatsApp)** | {{ $telefonoSeguro }} |
</x-mail::table>

## Mensaje

{!! $mensajeCitado !!}

Podés responder este mail para contestarle a {{ $nombreSeguro }}.
</x-mail::message>
