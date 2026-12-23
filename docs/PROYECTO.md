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

#### B6 – Listados y exportaciones
**Como** personal de la oficina **quiero** exportar los datos **para** trabajarlos y publicar los aprobados.
- Excel completo de inscriptos.
- Listado público de aprobados: número, apellido, nombre y DNI.

### Generales

#### G1 – Calidad y seguridad
**Como** municipio **queremos** un sitio confiable **para** proteger los datos de los vecinos.
- Revisión de seguridad y pruebas desde celulares y con la oficina. Cada épica incluye sus propios tests.

#### G2 – Puesta en producción
**Como** municipio **queremos** el sitio publicado **para** abrir la inscripción.
- Servidor (PHP 8.4 y envío de mails), copias de seguridad, fechas reales y prueba previa a la apertura.

## Orden sugerido

1. B1 y B2, en paralelo con F1.
2. B3 y B4, para conectar los pasos.
3. F2, F3, B5 y B6.
4. G1 y G2. Conviene confirmar el servidor desde el principio.
