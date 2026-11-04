<x-mail::message>
# Nueva consulta de becas

<x-mail::table>
| | |
|:--|:--|
| **Nombre** | {{ $nombre }} |
| **Email** | {{ $email }} |
| **Teléfono (WhatsApp)** | {{ $telefono }} |
</x-mail::table>

## Mensaje

{!! $mensajeCitado !!}

Podés responder este mail para contestarle a {{ $nombre }}.
</x-mail::message>
