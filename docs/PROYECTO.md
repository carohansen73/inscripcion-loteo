# Inscripción "Mi Lote – Mi Casa" – Tres Arroyos

## Descripción

Sistema web para inscribirse al sorteo de lotes municipales con fines sociales. Los vecinos se registran, cargan sus datos, su grupo familiar, sus ingresos, un fiador y la documentación requerida. La oficina de Desarrollo Territorial revisa cada inscripción y arma el listado de aprobados. El sorteo lo hace un escribano, fuera del sistema.

## Objetivo

Tener el sitio publicado y abierto a la inscripción en pocos días, de modo que:

- El vecino pueda completar la inscripción de a poco, desde el celular o la computadora, y saber en qué estado está.
- La oficina pueda revisar, pedir correcciones, aceptar o rechazar, cargar inscripciones en papel y exportar los listados.
- Los datos personales y los documentos queden protegidos.

## Reglas principales

El detalle está en el pliego de bases y condiciones (documento Word en `docs/`).

- Edad: de 18 a 65 años (bloquea). Residencia: 5 años en el distrito (la controla la oficina).
- Grupo familiar **no obligatorio**, configurable en `config/loteo.php`.
- Fiador obligatorio.
- Un DNI repetido entre inscripciones se marca para el revisor, sin avisar al usuario.
- Estados: borrador, en revisión, incompleta, aceptada, rechazada.
- El número de inscripción se asigna al enviar.
- La inscripción puede ser web o presencial (la carga la oficina).

## Arquitectura

Aplicación Laravel monolítica, con vistas renderizadas en el servidor.

| Capa | Tecnología |
|---|---|
| Backend | PHP 8.4, Laravel 13 |
| Vistas | Blade, Tailwind CSS 4, Flowbite y JavaScript, compilados con Vite |
| Base de datos | MySQL |
| Acceso | Laravel Breeze (registro con verificación de email) y Spatie Permission (roles y permisos) |
| Archivos | Disco privado, con nombre al azar; las fotos se achican con Intervention Image |
| Exportaciones | OpenSpout (Excel) y CSV |

**Roles:** ciudadano, administrador y superadmin. Las pantallas del panel se protegen por permiso (`App\Enums\UserPermission`).

**Modelo de datos:**

- `User`: la cuenta de acceso.
- `Persona`: DNI y datos personales. Sirve para el solicitante, los integrantes y el fiador.
- `Convocatoria`: fechas de apertura y cierre.
- `Inscripcion`: de una persona en una convocatoria; tiene integrantes, ingresos, fiador, documentos e historial.
- `TipoDocumento` y `Documento`: qué se puede subir y qué se subió.
- `EventoInscripcion` y `Auditoria`: cambios de estado y registro de acciones.

**Carpetas:** reglas configurables en `config/loteo.php`, lógica reutilizable en `app/Services`, estados y opciones en `app/Enums`, componentes visuales en `resources/views/components`.

## Cómo levantarlo

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# crear la base y configurar base de datos y correo en .env
php artisan migrate --seed
npm run build     # o npm run dev
```

Los tests usan una base aparte (`inscripcion_loteo_test`): `php artisan test`.

## Qué ya está hecho

- Esquema de base de datos, modelos y datos iniciales.
- Registro, login y recuperación de clave (falta verificarlos).
- Roles y permisos.
- Configuración de las reglas, identidad visual y plantillas de mail.
- Paleta de colores y home pública, con formulario de contacto.
- Pantallas "Mi inscripción" y "Administración", todavía vacías.

## Plan de desarrollo (épicas)

> **Lo que sigue son épicas, no tareas.** Quien tome una épica la desglosa en sus historias de usuario y tareas, y define cómo la va a desarrollar, antes de empezar. Cada épica es una tarjeta de Trello.

Están separadas en **front** (pantallas, formularios y JavaScript) y **back** (guardado, reglas, permisos, mails y archivos). Antes de empezar un par relacionado, quienes lo tomen acuerdan nombres de campos, rutas y mensajes de error.

### Reparto del equipo

- **Ingrid: las vistas (front).** Se encarga de todas las épicas de front: F1, F2, F3 y F5. Trabaja en `resources/views`, `resources/css` y `resources/js`, y en las imágenes de `public/img`.
- **El back no se toca desde el front.** Los modelos, migraciones, enums, servicios, controladores, requests, rutas, permisos y `config/` quedan del lado de quien hace el back. Las vistas usan los nombres que ya están definidos (modelos, campos, enums como `EstadoInscripcion`, permisos de `UserPermission` y nombres de rutas) y no los renombran.
- Si una vista necesita un dato, una ruta o un campo que todavía no existe, se le pide a quien hace el back en lugar de crearlo. Mientras tanto, la vista puede avanzar con datos de prueba.
- **Back:** las épicas B1 a B7 las toma la otra integrante del equipo.

### Front

#### F1 – Pasos de la inscripción
**Como** vecino **quiero** completar la inscripción por pasos **para** hacerla de a poco.
- Datos personales y domicilio, grupo familiar, ingresos y fiador, declaraciones juradas, revisión y envío.
- Carga de documentos en cada paso. Tiene que funcionar bien en celulares.

#### F2 – Seguimiento
**Como** vecino **quiero** ver el estado de mi inscripción **para** saber qué tengo que hacer.
- "Mi inscripción", mensajes de la oficina y corrección de lo observado.

#### F3 – Panel de la oficina
**Como** personal de la oficina **quiero** pantallas claras **para** revisar y cargar inscripciones.
- Listado con búsqueda y filtros, detalle, cambio de estado, carga presencial y botones de exportación.
- Búsqueda por número de inscripción, DNI, apellido o nombre (si se puede, también de los integrantes y del fiador).
- Filtros:
  - estado
  - canal (web o papel)
  - rango de fechas de envío
  - DNI repetido marcado para revisar
  - si tiene documentos pendientes o rechazados
  - si tiene grupo familiar
- Contadores por estado arriba del listado, orden por columnas y paginación.
- Los botones de descarga respetan los filtros que estén puestos.

#### F5 – Pantalla de la convocatoria
**Como** personal de la oficina **quiero** ver y manejar la convocatoria **para** abrir y cerrar la inscripción web.
- Fechas de apertura y cierre, con un aviso claro de si la inscripción está abierta o cerrada.
- Botón "Cerrar inscripción ahora" con confirmación, y botón para reabrirla.
- Cantidad de inscripciones que quedaron en borrador sin enviar.
- Con la inscripción cerrada, la home y "Mi inscripción" muestran un aviso.

#### F4 – Home y estilo general ✅ Hecha
**Como** vecino **quiero** un sitio claro y agradable **para** entender de qué se trata y cómo inscribirme.
- Paleta de colores y estilo general del sitio.
- Home: hero, requisitos, documentación, pasos y formulario de contacto.

### Back

#### B1 – Accesos
**Como** usuario **quiero** ingresar de forma segura **para** acceder solo a lo que me corresponde.
- Registro, login, verificación de email, recuperación de clave, roles y alta de administradores.

#### B2 – Documentos
**Como** vecino **quiero** que mis documentos estén protegidos **para** que solo los vea el personal autorizado.
- Subida, reemplazo y descarga privada; formatos y tamaños según el tipo de documento.

#### B3 – Inscripción y reglas
**Como** vecino **quiero** que mis datos se guarden y validen **para** no perder lo cargado.
- Guardado de cada paso, control de edad, grupo familiar configurable, DNI repetidos, ingresos y fiador.

#### B4 – Envío y estados
**Como** vecino **quiero** enviar mi inscripción y recibir avisos **para** saber que quedó registrada.
- Envío completo, número de inscripción, estados, historial, mails y fechas de la convocatoria.

#### B5 – Revisión y carga presencial
**Como** personal de la oficina **quiero** revisar y cargar inscripciones **para** que todas queden en el sistema.
- Búsqueda y filtros, cambio de estado con mensaje, permisos e inscripciones en papel.
- Los filtros de F3 se resuelven en el servidor y se reutilizan en las exportaciones de B6.

#### B6 – Listados y exportaciones
**Como** personal de la oficina **quiero** exportar los datos **para** trabajarlos y publicar los aprobados.
- Excel completo de inscriptos: una fila por inscripción, con el solicitante, los ingresos, el fiador, el estado, las fechas y el canal. Los integrantes del grupo pueden ir en otra hoja.
- La descarga respeta los filtros aplicados en el listado. Por ejemplo, si se filtra por "aceptadas", baja solo esas.
- Listado público de aprobados (punto 9 del pliego): número, apellido, nombre y DNI. Se puede descargar y también mostrar como página pública.
- Cada descarga queda registrada en `Auditoria`, porque tiene datos personales.
- Opcional: descargar en un ZIP los documentos de una inscripción.

#### B7 – Gestión de la convocatoria
**Como** personal de la oficina **quiero** cerrar y reabrir la inscripción web **para** respetar el calendario del pliego.
- Editar las fechas de apertura y cierre, con el permiso `GestionarConvocatorias`.
- Cierre manual: una columna `cerrada_en` en `convocatorias`, en lugar de cambiar la fecha de cierre, y la posibilidad de reabrir. Cada cierre y reapertura se registra en `Auditoria`.
- `Convocatoria::estaAbierta()` tiene que contemplar el cierre manual.
- **Con la inscripción cerrada:**
  - El vecino no puede crear, editar ni enviar una inscripción.
  - Las inscripciones **incompletas** se pueden seguir corrigiendo.
  - La oficina puede seguir cargando las inscripciones en papel recibidas antes del cierre.

### Generales

#### G1 – Calidad y seguridad
**Como** municipio **queremos** un sitio confiable **para** proteger los datos de los vecinos.
- Revisión de seguridad y pruebas desde celulares y con la oficina. Cada épica incluye sus propios tests.

#### G2 – Puesta en producción
**Como** municipio **queremos** el sitio publicado **para** abrir la inscripción.
- Servidor (PHP 8.4 y envío de mails), copias de seguridad, fechas reales y prueba previa a la apertura.

## Orden sugerido

1. B1 y B2, en paralelo con F1.
2. B3, B4 y B7, para conectar los pasos y bloquear el envío fuera de fecha. En paralelo, F5.
3. F2, F3, B5 y B6.
4. G1 y G2. Conviene confirmar el servidor desde el principio.

## Pendientes a definir (surgen del pliego)

Hay que cerrarlos con la oficina o dentro del equipo antes de tomar la épica que corresponde.

1. **Otro adulto que aporta ingresos (B3).** El pliego (punto 8) permite sumar al 100% los ingresos del solicitante y de "otro adulto ajeno al grupo familiar declarado", y al 50% los del resto del grupo. El modelo de datos todavía no tiene un lugar para ese adulto.
2. **Ingreso mínimo y tope de la cuota (B3).** La cuota es de 525 módulos × $574,55 = $301.639. Como no puede superar el 35% de los ingresos, hacen falta unos $861.825 por mes. El valor del módulo y el sueldo de referencia (administrativo categoría 2, 35 hs) tienen que ir en `config/loteo.php`.
3. **Formularios para descargar (F1 y B2).** El vecino descarga las declaraciones juradas, las imprime, las completa y firma en tinta azul, y las sube en PDF. La oficina tiene que pasar los modelos.
4. **Documentos que faltan en `TipoDocumentoSeeder`:** el pliego firmado en todas sus hojas (requisito 10) y el formulario de inscripción (punto 5a).
5. **Fiador (B3):** no puede ser jubilado ni pensionado, cumple los mismos requisitos que el solicitante (por ejemplo, la edad) y no puede ser uno de los deudores principales.
6. **Calendario:** `convocatorias` solo guarda apertura y cierre. El pliego también tiene fechas para la consulta, la evaluación, la publicación del listado y el sorteo. Falta decidir si se muestran en la home.
7. **Cantidad de lotes:** el pliego dice 72 en el objeto y 71 en el sorteo. Hay que confirmarlo antes de publicarlo.
8. **Quién cierra la inscripción (B7):** hoy `GestionarConvocatorias` lo tiene solo el superadmin. Si lo hace la oficina, hay que sumarlo al rol Admin en `UserPermission::paraRol()`.
9. **Correcciones después del cierre (B7):** falta definir si las inscripciones incompletas tienen un plazo para corregirse.
