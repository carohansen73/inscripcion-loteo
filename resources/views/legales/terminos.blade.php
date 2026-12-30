{{-- BORRADOR para revisar con Legales. Lo que falta definir está entre corchetes. --}}
@php($contacto = config('loteo.mails.contacto'))

<x-pagina-legal titulo="Términos y condiciones" actualizado="30/12/2026">
    <p>Estas son las condiciones para usar el sitio de inscripción a «Mi Lote – Mi Casa», de la Municipalidad de Tres Arroyos.</p>

    <h2>El pliego es lo que vale</h2>
    <p>Los requisitos, las fechas, el sorteo, el precio y la forma de pago están en el Pliego de Bases y Condiciones. Este sitio es un medio para inscribirse: si algo de lo que dice acá no coincide con el pliego, vale el pliego.</p>

    <h2>Tu cuenta</h2>
    <ul>
        <li>Es personal. Usá tus propios datos y un email al que tengas acceso, porque ahí te avisamos.</li>
        <li>No compartas tu clave. Si creés que alguien la conoce, cambiala y avisanos.</li>
        <li>Podemos deshabilitar una cuenta que use datos de otra persona o intente dañar el sitio.</li>
    </ul>

    <h2>Tu inscripción</h2>
    <ul>
        <li>Lo que cargás tiene carácter de declaración jurada. Los datos falsos pueden dejar la solicitud sin efecto.</li>
        <li>Se permite una sola inscripción por grupo familiar, con la excepción que prevé el pliego para menores con dos domicilios.</li>
        <li>Guardar los pasos no alcanza: la inscripción queda presentada recién cuando la enviás.</li>
        <li>Inscribirte no garantiza participar del sorteo ni recibir un lote. La oficina evalúa si cada solicitud cumple los requisitos.</li>
        <li>También podés inscribirte en papel, en {{ config('loteo.datos_de_contacto.direccion') }}.</li>
    </ul>

    <h2>Listado de aprobados</h2>
    <p>Si tu inscripción es aprobada, tu número de inscripción, apellido, nombre y DNI se publican en el listado que establece el pliego (punto 9).</p>

    <h2>Funcionamiento del sitio</h2>
    <p>Puede haber cortes por mantenimiento o fallas. Te recomendamos no dejar la inscripción para el último día. [A definir por Legales: qué pasa si el sitio no funciona cerca del cierre.]</p>

    <h2>Datos personales</h2>
    <p>Cómo usamos tus datos está en la <a href="{{ route('legales.privacidad') }}">Política de privacidad</a>.</p>

    <h2>Cambios y consultas</h2>
    <p>Si cambiamos estas condiciones, publicamos acá la versión nueva con su fecha. Ante cualquier duda, escribinos a <a href="mailto:{{ $contacto }}">{{ $contacto }}</a>.</p>
    <p>[A definir por Legales: ley aplicable y tribunales competentes.]</p>
</x-pagina-legal>
