{{-- BORRADOR para revisar con Legales. Lo que falta definir está entre corchetes. --}}
@php($contacto = config('loteo.mails.contacto'))

<x-pagina-legal titulo="Política de privacidad" actualizado="30/12/2026">
    <p>Esta página explica qué datos personales pide la inscripción a «Mi Lote – Mi Casa», para qué se usan y cómo podés verlos o corregirlos.</p>

    <h2>Quién es responsable</h2>
    <p>La Municipalidad de Tres Arroyos, a través de la Oficina de Desarrollo Territorial, {{ config('loteo.datos_de_contacto.direccion') }}. Email: <a href="mailto:{{ $contacto }}">{{ $contacto }}</a>.</p>

    <h2>Qué datos pedimos</h2>
    <ul>
        <li>Tuyos: DNI, CUIL, nombre y apellido, fecha de nacimiento, nacionalidad, estado civil, teléfono, email y domicilio.</li>
        <li>De tu grupo familiar, si corresponde, y de tu fiador: datos de identidad, vínculo e ingresos.</li>
        <li>Ingresos y documentación: DNI, constancia de residencia, comprobantes de ingresos y declaraciones juradas.</li>
        <li>De uso del sitio: dirección IP y navegador mientras tenés la sesión iniciada, por seguridad.</li>
        <li>Si nos escribís desde el formulario de contacto: tu nombre, email, teléfono y mensaje.</li>
    </ul>
    <p>Dar estos datos es voluntario, pero sin los que exige el pliego no podemos evaluar la inscripción. Si son falsos o están incompletos, la solicitud puede quedar sin efecto. Si cargás datos de otras personas, avisales antes.</p>

    <h2>Para qué los usamos</h2>
    <ul>
        <li>Crear tu cuenta y comprobar que sos vos.</li>
        <li>Evaluar si la inscripción cumple el Pliego de Bases y Condiciones.</li>
        <li>Avisarte por email de los cambios y las fechas de la inscripción.</li>
        <li>Publicar el listado de aprobados y hacer el sorteo.</li>
    </ul>

    <h2>Qué se publica</h2>
    <p>El pliego (punto 9) establece que se publica el listado de solicitantes aprobados con <strong>número de inscripción, apellido, nombre y DNI</strong>, en la página oficial de la Municipalidad, sus redes sociales y medios de comunicación. Los demás datos y los documentos no se publican.</p>

    <h2>Quién puede verlos</h2>
    <p>El personal municipal autorizado que evalúa las inscripciones y el escribano que hace el sorteo. La Municipalidad también puede consultar a otros organismos para verificar lo declarado (punto 7 del pliego). No vendemos tus datos ni los usamos para publicidad.</p>

    <h2>Cuánto tiempo los guardamos</h2>
    <p>[A definir por Legales: plazo de conservación de los datos y documentos, y qué pasa con los de quienes no resulten adjudicatarios.]</p>

    <h2>Cómo los protegemos</h2>
    <p>Los documentos se guardan en un espacio privado, las claves se guardan cifradas de forma que nadie puede leerlas, y el acceso del personal depende de sus permisos.</p>

    <h2>Cookies y servicios externos</h2>
    <p>Usamos solo las cookies necesarias para que el sitio funcione: la de tu sesión, la que protege los formularios y, si elegís «Recordarme», la que mantiene tu ingreso. No usamos cookies de publicidad ni de estadísticas.</p>
    <p>Las tipografías se cargan desde Google Fonts y Bunny Fonts, y el mapa de la oficina, desde Google Maps. Esos servicios reciben tu dirección IP al mostrar la página. Si nos escribís por WhatsApp, se aplican las condiciones de ese servicio.</p>

    <h2>Tus derechos</h2>
    <p>Podés pedir ver tus datos, corregirlos, actualizarlos o suprimirlos, según la Ley 25.326. Escribinos a <a href="mailto:{{ $contacto }}">{{ $contacto }}</a> o acercate a la oficina con tu DNI. Respondemos los pedidos de acceso dentro de los 10 días corridos y los de corrección o supresión dentro de los 5 días hábiles. Algunos datos pueden tener que conservarse por obligación legal.</p>
    <p>El titular de los datos personales tiene la facultad de ejercer el derecho de acceso a los mismos en forma gratuita a intervalos no inferiores a seis meses, salvo que se acredite un interés legítimo al efecto, conforme lo establecido en el artículo 14, inciso 3 de la Ley 25.326.</p>
    <p>La Agencia de Acceso a la Información Pública, en su carácter de órgano de control de la Ley 25.326, tiene la atribución de atender las denuncias y reclamos de quienes resulten afectados en sus derechos por incumplimiento de las normas vigentes en materia de protección de datos personales.</p>
</x-pagina-legal>
