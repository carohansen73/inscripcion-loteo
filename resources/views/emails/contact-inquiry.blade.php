<!DOCTYPE html>
<html lang="es">
<body style="font-family: sans-serif; color: #333; max-width: 600px; margin: 0 auto; padding: 24px;">

    <h2 style="color: #0284c7;">Nueva consulta de becas</h2>

    <table style="width:100%; border-collapse: collapse; margin-top: 16px;">
        <tr>
            <td style="padding: 8px 0; font-weight: bold; width: 140px;">Nombre:</td>
            <td>{{ $nombre }} {{ $apellido }}</td>
        </tr>
        <tr>
            <td style="padding: 8px 0; font-weight: bold;">Email:</td>
            <td><a href="mailto:{{ $email }}">{{ $email }}</a></td>
        </tr>
        @if($telefono)
        <tr>
            <td style="padding: 8px 0; font-weight: bold;">Teléfono:</td>
            <td>{{ $telefono }}</td>
        </tr>
        @endif
    </table>

    <hr style="margin: 20px 0; border-color: #e5e7eb;">

    <h3 style="color: #374151;">Mensaje:</h3>
    <p style="line-height: 1.6; background: #f9fafb; padding: 16px; border-radius: 8px; border-left: 4px solid #0284c7;">
        {{ $mensaje }}
    </p>

    <p style="font-size: 12px; color: #9ca3af; margin-top: 32px;">
        Enviado desde el sitio web de Becas Municipales
    </p>

</body>
</html>
