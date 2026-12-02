# Guía para quien modifique el proyecto

Guía corta: **si querés cambiar X, tocá estos lugares.** Para el diseño completo ver `PROPUESTA-ARQUITECTURA.md`; para el plan de trabajo, `BACKLOG.md`.

## Antes de empezar

- Se trabaja con **PHP 8.4** (el de Laragon por defecto puede ser otro: verificar con `php --version`).
- Correr los tests antes de dar algo por terminado: `php artisan test` (usan la base `inscripcion_becas_2026_test`, nunca la real).
- Estilo: `vendor/bin/pint <archivos>`. **No correrlo sobre `database/`**: reformatea migraciones ya aplicadas.
- **Nunca editar una migración ya aplicada.** Todo cambio de esquema es una migración nueva, con `down()`.
- Si se borra una clase a mano: `composer dump-autoload`.

## Dónde vive cada cosa

| Qué | Dónde |
|---|---|
| Rutas | `routes/web.php` (público y alumno), `routes/auth.php` (login, registro) |
| Reglas de cada beca (qué progenitores, ingresos, seguimiento) | `app/Enums/ScholarshipType.php` |
| Estados y tipos del dominio (valores en español) | `app/Enums/*` |
| Datos configurables (mayoría de edad, textos de tarjetas) | `config/becas.php` |
| Qué muestra cada tarjeta de la home y del panel | `app/Services/HomeCardsService.php` |
| Datos base (becas, convocatoria, instituciones, documentos, requisitos) | `database/seeders/*` |
| Documentos que se piden y a quién | seeders `DocumentTypeSeeder` y `DocumentRequirementSeeder` (tablas `document_types`, `document_requirements`) |
| Lógica de negocio | `app/Services/*` (los controllers solo reciben y responden) |
| Validación | `app/Http/Requests/*` |
| Pantallas | `resources/views/` (`student/` home y panel, `components/ui/` piezas reutilizables) |

## Recetas

### Agregar una beca nueva
1. `database/seeders/ScholarshipSeeder.php`: agregar la fila (`code` único, nombre, orden).
2. `app/Enums/ScholarshipType.php`: agregar el `case` con el mismo `code` y completar **todos** los `match` (progenitores, ingresos, etc.). Si falta alguno, falla.
3. `config/becas.php` → `cards`: agregar cómo se ve (título, color, ícono) y su ilustración: `resources/views/components/ilustraciones/{code}.blade.php` (ver "Cambiar textos, imágenes o colores de las tarjetas"). Sin esto la beca **no aparece** en la home.
4. Si usa un ícono nuevo: crear `resources/views/components/icons/<nombre>.blade.php`.
5. `database/seeders/DocumentRequirementSeeder.php`: qué documentos pide y a quién.
6. Correr `php artisan db:seed` (es seguro repetirlo) y agregar tests.

### Cambiar las reglas de una beca
`app/Enums/ScholarshipType.php`, y su test `tests/Feature/ScholarshipTypeTest.php`. Es el único lugar: el formulario y los documentos consultan ahí.

### Cambiar la mayoría de edad
`config/becas.php` → `majority_age`. Nada más (la usa `Person::isMinor()` y las reglas del enum).

### Pedir un documento nuevo, o cambiar a quién se pide
**Desde el panel** (lo normal): `/admin/requisitos` (permiso `gestionar_requisitos`, que el superadmin da por usuario). Ahí se agrega un tipo de documento nuevo (`/admin/requisitos/tipos`) y se lo pide a quien corresponda; ver "Requisitos de documentos (panel)".

**Por código** (solo para el listado inicial): `DocumentTypeSeeder` (code, nombre, `persona` o `inscripcion`, formatos) y `DocumentRequirementSeeder` (beca, documento, persona, paso, obligatorio, etapa). Los seeders usan `firstOrCreate`: no pisan lo que se cambió desde el panel, **pero vuelven a crear lo que se eliminó desde el panel** si se los corre de nuevo. Se corren una sola vez, al armar el entorno.

### Requisitos de documentos (panel)
Tablas `document_requirements` (qué se pide: beca, documento, persona, paso, etapa, obligatorio, cuándo, ayuda, orden) y `document_types` (qué papeles existen: código, nombre, `owner`, formatos, tamaño máximo del PDF). El checklist de cada alumno se arma leyendo `document_requirements` cada vez (`DocumentosService`): no hay nada que publicar, un cambio vale al instante para los borradores y las inscripciones nuevas.

| Si querés cambiar... | Tocá |
|---|---|
| Las reglas de los requisitos (agregar, editar, eliminar) y cómo se ordena la lista | `app/Services/GestionDeRequisitosService.php` |
| Qué combinaciones de beca, persona y paso se pueden elegir | `ScholarshipType::lugaresParaDocumentos()` (y `admiteDocumentoEn()`) |
| Qué se valida de un requisito | `app/Http/Requests/Admin/SaveRequirementRequest.php` |
| Las reglas de los tipos de documento y los formatos que se ofrecen | `app/Services/GestionDeTiposDeDocumentoService.php` (`FORMATOS`, `PDF_MAX_MB`, `PROTEGIDOS`) |
| Las pantallas | `resources/views/admin/requisitos/` y `resources/views/admin/tipos-de-documento/`; `Admin\RequirementsController` y `Admin\DocumentTypesController` |

**Reglas que hay que mantener** (con tests en `RequisitosDeDocumentosTest` y `TiposDeDocumentoTest`):
- Al agregar un requisito solo se ofrecen las combinaciones que el formulario tiene (`lugaresParaDocumentos`): si no, el requisito nunca se mostraría. **Si se agrega un paso nuevo al formulario o una persona nueva, hay que sumarla ahí.**
- Un mismo documento no se repite para la misma persona en la misma beca y etapa (clave única `document_requirements_unique`): no puede pedirse en dos pasos a la vez.
- Al editar un requisito se cambian obligatorio, cuándo (`siempre` o `renovacion`), ayuda y orden; **a quién y en qué paso no** (se elimina y se agrega de nuevo).
- **No se elimina el requisito del comprobante de ausencia** (`absent_parent_proof`): el código lo pide solo cuando madre o padre está ausente. Se puede dejar de exigir marcándolo no obligatorio. Los tipos `absent_parent_proof` y `cbu_image` los usa el código por nombre: no se eliminan.
- Un tipo de documento se elimina solo si ningún requisito lo pide y nadie subió uno (ni dado de baja). `owner` y `code` no se cambian después de crearlo; el código se arma solo con el nombre.
- Los formatos son PDF, JPG y PNG; el tamaño máximo vale para los PDF (las fotos se achican y tienen su tope en `config/becas.php`).
- Cada alta, cambio y baja queda en la auditoría, con el nombre dentro del propio registro (para que se siga leyendo si después se elimina).
### Instituciones
Tabla `institutions` (`name` único, `sort`, `is_active`). El listado inicial lo carga `InstitutionSeeder` (con `firstOrCreate`: no pisa lo que se cambió desde el panel); después se gestiona en `/admin/instituciones` (permiso `gestionar_instituciones`, que trae todo administrador porque no es delicado).

| Si querés cambiar... | Tocá |
|---|---|
| Las reglas (unificar, eliminar, activar) y qué muestra el listado | `app/Services/GestionDeInstitucionesService.php` |
| Qué se valida de un nombre (único sin distinguir mayúsculas ni tildes, espacios arreglados) | `app/Http/Requests/Admin/SaveInstitutionRequest.php` |
| Las pantallas | `resources/views/admin/instituciones/` (`index`, `formulario`, `unificar`); `Admin\InstitutionsController` |
| Qué instituciones se ofrecen en el paso Estudios | `Institution::scopeDisponibles` (usado por `InscriptionStepController` y `StudiesRequest`) |

- **"Otra"**: no es una fila; lo que el alumno escribe se busca o se agrega al listado, activa y al final (`EstudiosService`). Por eso hace falta **unificar duplicadas**.
- **Unificar**: pasa todas las inscripciones (también las dadas de baja, por eso se cuenta con `withTrashed`) a la institución elegida, que tiene que estar activa, y elimina la repetida. No se puede deshacer.
- **Eliminar**: solo si ninguna inscripción la tiene (ni dada de baja); si no, la clave foránea con `restrict` lo impediría. Se desactiva o se unifica.
- **Desactivar** la saca del desplegable para los alumnos nuevos, pero la inscripción que ya la tenía elegida la conserva y su alumno la sigue viendo al editar (`scopeDisponibles` incluye la elegida).
- Cada alta, cambio, unificación y baja queda en la auditoría (ver "Auditoría"). Tests: `tests/Feature/Admin/InstitucionesTest.php`.

### Fechas de la convocatoria (inscripción y seguimiento)
Tabla `calls` (`opens_at`, `closes_at`, `follow_up_opens_at`, `follow_up_closes_at`). Las modifica quien tenga el permiso, desde `/admin/convocatorias` (permiso `gestionar_convocatorias`, que el superadmin da por usuario). **Cada año se crea una convocatoria nueva**; no se reutiliza la anterior ni se borra (las inscripciones apuntan a ella). Estudio y Transporte comparten siempre las mismas fechas. Los alumnos ven la última convocatoria que ya abrió: `Call::current()`.

| Si querés cambiar... | Tocá |
|---|---|
| Qué se valida (orden de las fechas, año único, que no se pisen dos convocatorias) | `app/Http/Requests/Admin/SaveCallRequest.php` (una sola para crear y editar; al editar no se pide el año) |
| Qué se hace al guardar y lo que queda en la auditoría | `app/Services/GestionDeConvocatoriasService.php` |
| El listado y el formulario | `resources/views/admin/convocatorias/index.blade.php` y `formulario.blade.php`; `Admin\CallsController` |
| Cómo se calcula "abierta / próxima / cerrada" | `Call::isOpen()` y `Call::estado()` (en `app/Models/Call.php`) |

**Reglas:** el año no se cambia después de crearla; el cierre es posterior a la apertura; el seguimiento (opcional, se cargan las dos fechas o ninguna) abre después del cierre; dos convocatorias no pueden pisarse. Cambiar las fechas tiene efecto inmediato en los alumnos (`Call::isOpen()` y `ScholarshipStatus::canEdit`): adelantar el cierre bloquea los borradores y retrasarlo los vuelve a abrir. El alta y cada cambio quedan en la auditoría (quién, y el nombre y las fechas de antes y de después), y el listado muestra la última modificación de cada convocatoria. Tests: `tests/Feature/Admin/ConvocatoriasTest.php`. Cada pantalla de configuración tiene su propio permiso (para agregar uno, ver "Usuarios del panel"): lo delicado, como las fechas, se da por usuario; lo que no lo es, como las instituciones, lo trae el rol administrador.

### Agregar un endpoint JSON (para el formulario con JavaScript)
`routes/api.php`, dentro del grupo que ya tiene `auth:sanctum`, `verified` y `enabled`. Controller delgado + `FormRequest` + Service + Policy, igual que una ruta web; devolver JSON. Si el pedido trae `Accept: application/json`, Laravel responde los errores de validación como 422 con los errores por campo. Cada endpoint nuevo lleva su test en `tests/Feature/Api/`.
En el `.env` local tiene que estar `SANCTUM_STATEFUL_DOMAINS` con el host de Laragon; si no, el navegador recibe 401 y el sitio muestra "Tu sesión venció" aunque la sesión esté viva. Ojo con el puerto: si se abre con `php artisan serve` (`127.0.0.1:8000`), la lista tiene que llevar `127.0.0.1:8000` (con el puerto); `127.0.0.1` solo no alcanza. Después de cambiarlo: `php artisan config:clear`.

### Cómo está armado un paso del formulario (ejemplo: Identidad)
Cada paso son siempre las mismas piezas, una por responsabilidad:

| Pieza | Archivo (Identidad) | Qué hace |
|---|---|---|
| Pantalla | `resources/views/student/inscription/identity.blade.php` + `InscriptionStepController@identity` | Dibuja el formulario vacío. Pasa las URLs con `data-*`. |
| JavaScript | `resources/js/pages/identity-step.js` | Carga los datos (GET), guarda (PUT), muestra errores. |
| Ayudas de JS | `resources/js/lib/http.js` (pedidos a la API) y `resources/js/lib/form.js` (llenar, leer, errores) | Sirven a todos los pasos. |
| API | `routes/api.php` → `Api\IdentityController` (`show` / `update`) | Recibe y responde JSON. No tiene lógica. |
| Validación | `app/Http/Requests/Inscription/IdentityRequest.php` | Reglas, mensajes y nombres de campo. También decide si puede entrar (`authorize`). |
| Guardado | `app/Services/IdentityStepService.php` | Lo que se hace con los datos ya validados. |
| Forma del JSON | `app/Http/Resources/IdentityResource.php` | Qué campos salen en la respuesta. |
| Permiso | `app/Policies/InscriptionPolicy::fill` | Hay inscripción vigente y alguna beca editable. |

Convenciones: el `name` de cada campo HTML = la clave del JSON = la columna; el error de un campo va en `[data-error-for="nombre"]` (lo pone `<x-ui.field>`); los botones que guardan llevan `data-action`.

- **Agregar un campo a Identidad:** columna (migración nueva) → `$fillable` de `Person` → regla y nombre en `IdentityRequest` → `IdentityResource` → `<x-ui.field>` en la vista. El JavaScript no se toca.
- **Cambiar una regla de validación:** solo `IdentityRequest` (o `app/Rules/Cuil.php` para el CUIL).
- **Agregar un paso nuevo:** copiar esas piezas con otro nombre, agregar la ruta web y la de API, y sumar `resources/js/pages/<paso>-step.js` a `vite.config.js` (`input`).
- Después de tocar JavaScript o CSS: `npm run build` (o `npm run dev` mientras se trabaja).

### Marco de los pasos (progreso, continuar, salir, bajas)
Todas las pantallas de paso van dentro del mismo marco:

| Qué | Dónde |
|---|---|
| Qué pasos tiene cada beca y a dónde lleva "Guardar y continuar" | `app/Services/PasosService.php` (`PASOS_ESTUDIO`, `PASOS_TRANSPORTE`, `$rutasDePasos`) |
| Cómo se ve la barra de progreso y los "Darme de baja" (cada paso es un ícono en un círculo con su nombre abajo; los íconos salen de `config/becas.php` → `iconos_de_pasos`, clave del paso => archivo de `components/icons/`; paso nuevo = agregar su clave ahí) (el marco son dos cards sobre fondo gris: progreso y pasos, y el paso con su formulario) | `resources/views/components/inscripcion/marco.blade.php` |
| Botón "Guardar y continuar" | `resources/views/components/inscripcion/botones.blade.php` (los maneja el JS del paso) |
| Pedir confirmación antes de la baja | `resources/js/lib/confirmar.js` (formularios con `data-confirmar`) |

- **Pantalla de un paso nuevo:** el controller llama `$pasos->marcoDe($request->user(), 'clave')` y pasa `$marco` a la vista; la vista usa `<x-inscripcion.marco :marco="$marco" titulo="...">` con `<x-inscripcion.botones />` al final del formulario; el formulario lleva `data-url-siguiente` (sacado de `$marco`). Por último, poner la ruta del paso en `$rutasDePasos` de `PasosService`.
- Si el alumno pidió las dos becas rigen los pasos de Estudio. Una beca retirada no cuenta.
- Todavía no se bloquean pasos: se puede entrar a cualquiera que ya tenga pantalla. Si el paso siguiente no está hecho, "Guardar y continuar" lleva a Mi panel.

### Paso "Estudios" (carrera, año, institución, ciudad)
Mismo patrón que Identidad, pero los datos viven en la **inscripción** (no en `people`).

| Qué | Dónde |
|---|---|
| Campos y reglas (año y ciudad solo si rige Estudio) | `app/Http/Requests/Inscription/StudiesRequest.php` |
| Guardar y resolver "Otra" institución (busca igual o agrega al listado) | `app/Services/EstudiosService.php` |
| Qué devuelve la API | `app/Http/Resources/StudiesResource.php` |
| Pantalla y JavaScript | `resources/views/student/inscription/studies.blade.php`, `resources/js/pages/paso-estudios.js` |

- "Otra" viaja como `institution_id = "otra"` más `institution_other` con el nombre (`Institution::OTRA`).
- Qué beca rige el formulario: `InscriptionService::tipoQueRige`.

### Paso "Extra" (Estudio) y valor del pasaje (Transporte)
Los datos viven en la **inscripción**. Mismo patrón que Estudios.

| Qué | Dónde |
|---|---|
| Campos y reglas del Extra (vivienda, vehículo, ocupación, ingresos) | `app/Http/Requests/Inscription/ExtraRequest.php` |
| Opciones de vivienda | `app/Enums/Housing.php` (agregar un caso no requiere migrar) |
| Guardar / qué devuelve la API | `app/Services/ExtraService.php`, `app/Http/Resources/ExtraResource.php` |
| Quién puede cargarlo (solo si rige Estudio) | `InscriptionPolicy::cargarExtra`, `ScholarshipType::pideDatosExtra` |
| Pantalla y JavaScript | `resources/views/student/inscription/extra.blade.php`, `resources/js/pages/paso-extra.js` |

- **Valor del pasaje (por viaje, no por mes):** se pide en el paso Estudios (`StudiesRequest`, campo `ticket_price`) cuando pidió Transporte, aunque rija Estudio. La regla está en `ScholarshipType::pideValorDelPasaje` y se consulta con `InscriptionService::pideValorDelPasaje`.

### Madre y padre (o tutora y tutor)
La misma pantalla y la misma API sirven para los tres casilleros del formulario (`madre`, `padre` y `progenitor`, ver `app/Enums/FamilySlot.php`). Lo que queda guardado es siempre un vínculo `madre` o `padre`.

| Qué | Dónde |
|---|---|
| Campos y reglas (ausencia, ocupación e ingresos según la beca) | `app/Http/Requests/Inscription/FamilyMemberRequest.php` |
| Guardar y compartir personas entre hermanos | `app/Services/FamiliaService.php` |
| Qué casilleros pide cada beca | `ScholarshipType::casillerosAPedir` |
| Quién puede completarlos | `InscriptionPolicy::cargarFamiliar` |
| Pantalla y JavaScript | `resources/views/student/inscription/family.blade.php`, `resources/js/pages/paso-familiar.js` |

- La persona se busca por DNI. **Si ya existe, quien la carga tiene que demostrar que la conoce**: el CUIL (que se calcula del DNI, no prueba nada por sí solo) y la **fecha de nacimiento** tienen que coincidir con lo que figura (`IdentificacionDePersonasService`). Si no, el aviso es genérico ("No pudimos validar los datos de esa persona…"), no se muestra ni se modifica nada y cuenta como intento fallido (10 por hora por inscripción). Sin esto, escribir un DNI alcanzaba para ver y pisar los datos de otra persona. Lo mismo vale para los hijos y para el titular de la cuenta de cobro.
- Si la persona existe y no tiene cuenta, sus datos se actualizan con lo que se mandó, menos la fecha de nacimiento que figuraba (nunca se pisa). Si tiene **cuenta propia**, no se modifica y a quien la carga no se le muestran su domicilio, teléfono ni email (`FamilyMemberResource`; en el formulario esos campos vuelven vacíos). Quien carga por el alumno desde el panel (administración) no necesita acertar la fecha, pero sí el CUIL.
- Si alguien no puede cargar ni registrarse porque la fecha figura mal, la administración la corrige en **Personas** (ver esa receta).
- Ausente (solo Estudio): no se guarda persona, solo el motivo. La persona anterior no se borra. **Un alumno menor de edad no puede dejar ausentes a la madre y al padre a la vez** (tiene que figurar alguien que responda por él): `FamilyMemberRequest::after()` lo rechaza con el error en `absence_reason`; si es mayor, puede. Tests: `tests/Feature/Api/FamilyMemberApiTest.php`.
- **Cambio en el acto al elegir "No la puedo cargar":** el desplegable de ausencia (`paso-familiar.js`) esconde los datos y vuelve a pedir la lista de documentos con `GET /api/inscription/documents?step=madre&ausente=1` (`DocumentosService::pedidos($inscripcion, $paso, $ausente)`): aparece el comprobante de ausencia en lugar de los documentos de la persona, sin esperar a guardar. Un solo "Guardar y continuar" guarda los datos y sube el archivo (la clave del comprobante no cambia al guardar). El parámetro solo vale en los pasos madre y padre. Tests: `DocumentsApiTest`.
- Estudio pide madre y padre; Transporte, **un solo casillero** (`progenitor`) y solo si el alumno es menor de 18. Si rigen las dos becas, rige Estudio y no hay paso de Transporte.
- **No existe el vínculo "responsable".** Una tutora o un tutor se carga como "madre o tutora" o "padre o tutor". En el casillero de Transporte (`/api/inscription/family/progenitor`) el alumno elige en el campo `relationship` si carga a su madre o a su padre, y se guarda con ese vínculo: por eso, si después suma Estudio, esos mismos datos aparecen en el paso "Madre" (o "Padre").
- **Transporte y Estudio comparten a la madre y al padre, sin duplicar.** En el paso de Transporte el alumno elige a su madre o a su padre (el desplegable `relationship`; no ofrece a quien se declaró ausente: `FamiliaService::vinculosElegibles`). Al elegir, `GET /api/inscription/family/progenitor?relationship=madre|padre` trae los datos que ya cargó Estudio (o el formulario vacío si no hay) y el `PUT` guarda sobre esa misma fila: nunca se cambia el vínculo de una fila ya cargada. Lo elegido queda en `inscription_scholarships.parent_member_id` (la fila de Transporte); `FamiliaService::elegidoParaTransporte` lo devuelve y, si no eligió y hay una sola persona presente, usa esa. La ficha de administración de Transporte (`DetalleAdminService::familiaDeLaBeca`) y sus documentos muestran solo a esa persona. Al revés, si cargó a un progenitor en Transporte, el paso de Estudio ya lo trae y solo pide lo que Transporte no pide (ocupación e ingresos). Tests: `FamilyMemberApiTest`, `DetalleDeInscripcionTest`.
- Hay una sola madre y un solo padre por inscripción. Si el alumno ya había cargado a esa persona con el otro vínculo (la cargó como madre y ahora dice padre) y es la única, se cambia el vínculo de la misma fila; nunca se pisan una madre y un padre ya cargados. Si queda solo Transporte y elige "madre" con otra persona, se cambia la madre. Ver `FamiliaService::miembroParaGuardar`.
- Qué pasos aparecen en la barra lo decide `PasosService::pasosDe` (un mayor de edad en Transporte no ve el de madre o padre).
### Hijos del alumno (solo Estudio, sin tope)
Viven dentro de la pantalla de Identidad, pero con su propia API. Cada hijo son dos filas: sus datos en `people` y el vínculo "es hijo" en `household_members`.

| Si querés cambiar... | Tocá |
|---|---|
| Qué datos se piden de cada hijo y cómo se validan | `app/Http/Requests/Inscription/ChildrenRequest.php` |
| Qué se guarda y cómo (agregar, mantener, quitar) | `app/Services/HijosService.php` |
| Qué devuelve la API | `app/Http/Resources/ChildResource.php` |
| Quién puede cargar hijos (hoy: Estudio) | `ScholarshipType::pideHijos()` y `InscriptionPolicy::cargarHijos` |
| Las rutas | `routes/api.php` (`/api/inscription/children`, GET y PUT) |
| La lista en pantalla (campos, textos) | la sección "Tus hijos" de `resources/views/student/inscription/identity.blade.php` |
| El comportamiento de agregar y quitar | `resources/js/pages/paso-hijos.js` |
| Qué documentos se le piden a cada hijo (el DNI, etc.) | no está acá: es `document_requirements` con `subject = hijo` (se dibujan solos); el servidor arma la lista con `DocumentosService::plantillaDeHijo` |

**Estado de cada documento:** la etiqueta de la derecha de cada tarjeta (verde "Aprobado", rojo "Rechazado", ámbar "En revisión", con icono) la pinta `pintarEtiquetaDeEstado` en `resources/js/lib/documentos.js` (ahí se cambian textos y colores); sirve igual para los documentos del alumno, de madre y padre y de cada hijo. El motivo del rechazo sigue en el texto de abajo.

**Los documentos de cada hijo se eligen en la propia tarjeta del hijo**, en el momento en que se lo carga (no abajo, en la sección "Documentos" del paso, que solo muestra los del alumno: `iniciarDocumentos(..., { ignorarSujetos: ['hijo'] })`). Como el hijo todavía no existe, la pantalla recibe de antemano qué se le pide (`data-requisitos-hijo`, de `plantillaDeHijo`); elegir un archivo no lo sube, y al guardar se guardan primero los hijos y después se sube cada archivo con su clave real (`tipo:hijo:id`). La respuesta de la API de hijos trae el `id` de la persona y sus `documentos` (lo pedido y el archivo si ya se subió). Para pedir otro documento por hijo basta una fila en `document_requirements` (paso identidad, sujeto hijo).

Cómo funciona: el JavaScript manda **la lista completa** y el servidor deja guardado exactamente eso. Si un hijo ya no está en la lista, se borra su vínculo (la persona queda en `people`). Si el DNI ya existía en `people`, se reutiliza esa persona (solo si la fecha de nacimiento escrita es la que figura: `IdentificacionDePersonasService`; si no, aviso genérico) y no se le pisan los datos, solo se completan los que faltaban. Las fotos del DNI de cada hijo se conectan en el sprint 5.

### Documentos: qué se pide y cómo se suben
| Quiero cambiar... | Dónde |
|---|---|
| Qué documento se pide, a quién y en qué paso | el panel (`/admin/requisitos`; ver "Requisitos de documentos (panel)") |
| Formatos permitidos y tope de los PDF de un documento | el panel (`/admin/requisitos/tipos`) o la tabla `document_types` (`allowed_formats`, `max_kb`) |
| Tope de las fotos, tamaño al que se achican, calidad, disco | `config/becas.php` → `documentos` |
| Qué personas corresponden a cada requisito (hijos, madre o padre ausente) | `DocumentosService::destinatarios` |
| Cómo se valida y guarda el archivo | `ArchivoSeguroService` |
| Quién puede ver un archivo | `DocumentosService::puedeVer` (el dueño) y `puedeVerComoAdministrador` (permiso `ver_inscripciones`, solo inscripciones ya enviadas) |

- El formato se decide por el contenido real del archivo. Las fotos se guardan como JPEG de hasta 1600 px y sin datos EXIF; los PDF, tal cual.
- Los archivos van al disco privado con nombre al azar, ordenados en `storage/app/private/documentos/{año de la convocatoria}/{id de la persona alumna}/` (`ArchivoSeguroService::carpetaDe`; es el ID interno y no el DNI, porque el DNI se puede corregir; si se corrige, la carpeta no se renombra: cada documento guarda su ruta completa) y se sirven solo por `/documentos/{id}`, a su dueño y a los administradores con permiso (nunca los de un borrador).
- **Los documentos permanentes son de la persona, no de su rol:** quien figura como madre o padre en la inscripción de un hijo y después se inscribe él, no vuelve a subir su DNI (se busca por persona y tipo, sin mirar con qué rol se subió: `DocumentosService::vigenteDe`). La única excepción es el comprobante de ausencia, que queda a nombre del alumno y se distingue por familiar (madre o padre). Test: `DocumentsApiTest`.
- Subir de nuevo reemplaza: se borran el registro y el archivo anterior (no quedan huérfanos). Sacar un documento también borra su archivo.
- En pantalla: `<x-inscripcion.documentos paso="..." />` (dentro del formulario del paso, antes del botón) y `resources/js/lib/documentos.js`. Elegir un archivo no lo sube: se sube al tocar "Guardar y continuar", después de guardar los datos. Para sumar documentos a un paso nuevo: poner el componente y, en el JS del paso, llamar `documentos.cargar()` al abrir y `documentos.claves()` / `documentos.despuesDeGuardar(clavesAntes)` al guardar (ver `paso-estudios.js`).
- La API es `/api/inscription/documents` (listar con `?step=`, subir, sacar). Cada pedido tiene una `key` que la pantalla manda al subir.
### Revisar y enviar
| Quiero cambiar... | Dónde |
|---|---|
| Qué datos son obligatorios para poder enviar | `EnvioService` (`ALUMNO_OBLIGATORIO`, `FAMILIAR_OBLIGATORIO` y los métodos `...Completo`). **Tienen que coincidir con los `required` de cada FormRequest**: si agregás un campo obligatorio allá, sumalo acá |
| Qué documentos son obligatorios | `document_requirements` (ver "Documentos") |
| Qué se guarda como copia de lo enviado | `EnvioService::fotografia` |
| El texto o el aspecto de la pantalla | `resources/views/student/inscription/review.blade.php` |

- **Cada beca tiene su propio formulario** (Estudio y Transporte no se mezclan, aunque los datos se guarden una sola vez para no duplicarlos): el alumno elige en su panel con qué beca trabaja (el botón de cada tarjeta va a `inscripcion.comenzar`, que la recuerda en la sesión: `InscriptionService::activar` y `becaActiva`) y todo lo demás sale de las reglas de esa beca (`tipoQueRige`): sus pasos, su barra de progreso (que dice "Inscripción a la Beca de ..."), sus documentos y su envío (`EnvioService::enviar` envía solo esa beca). Quien completa Transporte no ve ni puede cambiar hijos, ingresos, datos extra, año y ciudad ni los documentos de Estudio (las rutas y la API de esos pasos devuelven 403 o vuelven al panel). Sin elegir (o si la elegida ya no se puede completar), se usa la primera que se pueda completar, Estudio antes que Transporte. La administración usa `todasLasPedidas: true` para ver cada beca con las reglas de todo lo pedido. Los datos compartidos (datos personales, institución y carrera, madre o padre) son uno solo; al guardar a un familiar sin ocupación ni ingresos (Transporte) se conservan los que cargó Estudio (`FamiliaService::guardar`). En los tests, la beca elegida se simula con `->withSession(['beca_activa' => 'transport'])`.
- Un paso está completo cuando tiene todos sus datos y todos sus documentos obligatorios. La barra de progreso tilda los completos. **Un documento rechazado sin reemplazar cuenta como pendiente** (sea obligatorio o no): no se puede enviar hasta cambiarlo (o sacarlo, si es opcional); la pantalla dice "Reemplazar el documento rechazado: ..." (`DocumentosService::faltantes`).
- Al enviar, las becas en borrador (o incompleta) pasan a `en_revision`, se completa `reference` y `submitted_at`, se guarda `snapshot` y queda un evento en el historial.
- Desde `en_revision` el alumno ya no puede editar: lo corta la policy `fill` (`ScholarshipStatus::canEdit`).
### Mails
Todos los mails comparten el mismo marco (cabecera, pie y colores); cada uno solo escribe su contenido.
| Quiero cambiar... | Dónde |
|---|---|
| Colores de todos los mails | `resources/views/vendor/mail/html/themes/becas.css` (la marca es el índigo `#4f46e5`) |
| Nombre de la cabecera y firma del pie | `config/becas.php` → `mails` |
| Cabecera, pie o estructura general | `resources/views/vendor/mail/html/*.blade.php` (y `text/` para la versión en texto) |
| El texto de la confirmación de envío | `resources/views/emails/inscripcion-enviada.blade.php` (`App\Mail\InscripcionEnviada`) |
| Los textos de cada cambio de estado | `App\Mail\EstadoDeInscripcionCambiado::textos()` y `emails/estado-de-inscripcion.blade.php` |
| El mail de la sección de contacto | `emails/contact-inquiry.blade.php` (`App\Mail\ContactInquiry`); el destinatario está en `ContactoController` |

- **Mail nuevo:** `php84 artisan make:mail NombreDelMail --markdown=emails.nombre-del-mail`, y en la vista usar `<x-mail::message>`, `<x-mail::panel>`, `<x-mail::button>` y `<x-mail::table>`. Así hereda el marco solo.
- **Cola:** los mails de aviso al alumno implementan `ShouldQueue`: salen por la cola (`QUEUE_CONNECTION=database`). Hace falta un proceso `php84 artisan queue:work` corriendo (en local para ver el mail en el log; en el servidor, siempre, con supervisor). Sin worker, los mails se acumulan en la tabla `jobs`.
- **Texto escrito por una persona** (consulta de contacto, observaciones): se pasa siempre escapado **como HTML y como Markdown** (si no, un `[texto](http://...)` llega como enlace y `![](...)` como imagen): ver `ContactInquiry::escaparMarkdown()` y su test en `ContactTest`.
- **Propiedades públicas del mailable:** pasan solas a la vista y pisan lo que se mande en `with`. Si un dato necesita limpiarse antes de mostrarse, que no sea público.
- **Pendiente antes de publicar:** SMTP de `becas@tresarroyos.gov.ar` (`MAIL_*` del `.env`) y `MAIL_FROM_ADDRESS`.
### Cómo funciona pedir y darse de baja de una beca
Todo está en `app/Services/InscriptionService.php` (`enroll` y `withdraw`); el controller (`InscriptionController`) solo lo llama y la regla de quién puede darse de baja está en `app/Policies/InscriptionScholarshipPolicy.php`.
- Hay **una inscripción por persona y convocatoria**; las becas pedidas cuelgan de ella.
- Darse de baja de una beca la deja en estado `retirada` (no se borra la fila). Si era la última, la inscripción se elimina de forma lógica y `InscriptionService::close` llama a `app/Services/LimpiezaDeBajaService.php`, que **borra todo lo que no hace falta para la auditoría** (para no ocupar espacio en el servidor; si el alumno se vuelve a inscribir, carga todo de nuevo):
  - Se borra: documentos y archivos del año, familia cargada, los datos escritos en la inscripción (`COLUMNAS_DE_DATOS`: si se agrega un dato nuevo a `inscriptions`, sumarlo ahí), el motivo de decisión de las becas, los documentos de la persona (DNI, plan de estudios, comprobante de ausencia) y los familiares que quedaron sin uso (se borra la fila de `people`).
  - Se conserva: la fila de la inscripción (referencia, convocatoria, alumno, `submitted_at`), sus becas en `retirada`, el historial, la cuenta y la persona del alumno.
  - Una persona **no pierde sus documentos** si todavía se usa (`enUso`): otra inscripción viva suya (otro año, aunque esté aprobada o rechazada), la inscripción de un hermano que comparte madre o padre, o una cuenta de cobro. Si aparece otro lugar que dependa de una persona, sumarlo en `enUso`.
  - Los archivos se borran del disco después de confirmar la transacción (`DB::afterCommit`).
  - `php artisan becas:limpiar-bajas` aplica la misma limpieza a las inscripciones ya dadas de baja (se puede repetir). Tests: `tests/Feature/LimpiezaDeBajaTest.php`.
  - Los textos de confirmación de la baja (`marco.blade.php` y `scholarship-card.blade.php`) avisan que se borran los datos si es la única beca.
- Todo queda en `inscription_events` con quién lo hizo. **No borrar ese historial**: es la constancia ante un reclamo.
- Para cambiar qué estados permiten darse de baja: `ScholarshipStatus::canWithdraw()`.
- Las cuentas de administración no se inscriben: `InscriptionService::enroll` lanza `InscriptionNotAllowedException` y ni siquiera ven Mi panel: `PanelController` y `HomeController` los mandan al panel de administración, y el login también (`AuthenticatedSessionController`). Su único acceso al sitio es **Mi perfil** (abajo del menú del panel), para cambiar su email o su clave; la barra de esa pantalla no les muestra "Mi panel" (ver "Usuarios del panel").

### Agregar un estado a las becas pedidas
`app/Enums/ScholarshipStatus.php`: nuevo `case` y completar `label()`, `tone()` y `actionLabel()`; decidir si entra en `canWithdraw()` y en `isRequested()`. No hace falta migración (se guarda como texto). Revisar las pantallas del admin que filtren por estado.

### Agregar un rol
Seguir los 3 pasos del comentario de `app/Enums/UserRole.php`. Además: su `label()` (se muestra en la pantalla de usuarios), qué permisos trae en `UserPermission::paraRol()` y decidir si se puede dar desde esa pantalla (`GestionDeUsuariosService`; ver "Usuarios del panel").

### Panel de administración: agregar una pantalla
1. Un permiso nuevo si hace falta: `app/Enums/UserPermission.php` (seguir los 3 pasos del comentario; el panel se autoriza con permisos, no con roles).
2. Controller en `app/Http/Controllers/Admin/` y su ruta dentro del grupo `/admin` de `routes/web.php`, con `permission:...` si es distinto de entrar al panel.
3. Vista en `resources/views/admin/` con `<x-admin-layout titulo="...">`.
4. Un bloque `@can(UserPermission::X->value) ... @endcan` con un `<x-admin.enlace>` en el menú de `resources/views/layouts/admin.blade.php` (busca "MENÚ"); solo lo ven quienes tienen el permiso. Cada enlace lleva un icono (`icono="nombre"`): el nombre y el dibujo se agregan en `resources/views/components/admin/icono.blade.php` (copiar el trazado de la versión "outline" de heroicons.com).
5. **La ayuda del panel:** sumar (o actualizar) la sección de esa pantalla en `resources/views/admin/ayuda.blade.php` (es el manual para quienes administran, en `/admin/ayuda`, con el enlace al pie del menú). Cada sección va envuelta en el `@can` del mismo permiso, y también tiene que figurar en el índice de arriba. Test: `tests/Feature/Admin/AyudaTest.php`. Cambiar una pantalla sin actualizar su sección deja el manual desactualizado.

### Panel de administración: avisos de "salió bien" o "salió mal"
Cualquier acción del panel avisa en una **ventana al centro** (con el fondo borroso, botón "Entendido", Esc o tocar afuera para cerrar), así no se pasa por alto aunque el formulario esté abajo de todo. No hay que hacer nada en cada pantalla: el controller redirige con `->with('status', 'Mensaje')` (salió bien: "Listo") o `->with('error', 'Mensaje')` (salió mal: "No se pudo completar"). Lo dibuja `resources/views/components/admin/aviso.blade.php`, llamado desde `layouts/admin.blade.php`; ahí se cambian el diseño y los títulos. Los errores de un campo (validación) siguen apareciendo junto al campo. Tests: `PanelDeAdministracionTest`.

### Panel de administración: detalle de una inscripción
| Quiero cambiar... | Dónde |
|---|---|
| Qué datos trae cada bloque (becas, familia, ingresos, familiares inscriptos, historial de becas) | `app/Services/DetalleAdminService.php` (un método por bloque; el historial lo arma `HistorialDelAlumnoService`, ver "Historial de becas") |
| Cómo se ve la pantalla | `resources/views/admin/inscripciones/show.blade.php` (una `<section>` por bloque; cada título lleva un círculo con su número seguido: `x-admin.titulo-de-seccion` con `@php($n++)` antes y `:numero="$n"`, y el resumen un avatar con las iniciales: `x-admin.avatar`) |
| **Los grupos de documentos** (estudios, madre, padre, información extra; sin el DNI, que va con cada persona): a cuál va cada uno, el orden y los contadores | `DetalleAdminService::agruparDocumentos` y `grupoDe` |
| Una fila de documento (estado, archivo, botones de aprobar y rechazar) | `resources/views/admin/inscripciones/_documento.blade.php` |
| Qué datos de una persona se muestran | `resources/views/components/admin/persona.blade.php` (`<x-admin.dato>` por dato) |
| Quién puede ver una inscripción | `InscriptionPolicy::verComoAdministrador` + permiso `ver_inscripciones` en la ruta |
| Qué cuenta como "enviada" (lo único que ven los admins) | `Inscription::scopeEnviada` (usa `ScholarshipStatus::enviadas()`) |

- Los documentos se ven **en grupos plegables** (así no son una lista larga de archivos, sobre todo con varios hijos): cada grupo muestra cuántos van aprobados, sin revisar, rechazados o faltan; se abre solo el que tiene algo pendiente y queda cerrado el que está todo aprobado. Un documento nuevo va a un grupo según su sujeto y su paso (`grupoDe`).
- **La ficha es de UNA beca** (`?beca=study` o `?beca=transport`; sin indicar, Estudio si la pidió, o la que tenga). Aunque por dentro sea una sola inscripción (para no duplicar datos), para la administración Estudio y Transporte son dos inscripciones separadas: si el alumno pidió las dos, la ficha tiene dos pestañas y cada una muestra solo lo que esa beca pide (Transporte no muestra hijos, ingresos, datos extra ni los documentos de Estudio) y solo su decisión. Las reglas salen de `ScholarshipType` (`pideHijos`, `pideDatosExtra`, `asksParentIncome`, `pideAnioYCiudad`, `pideValorDelPasaje`) y los documentos de `DocumentosService::pedidosDeLaBeca` (los requisitos de esa beca). Los documentos rechazados que frenan una decisión son los de esa beca (`rechazados($inscripcion, $tipo)`). Los enlaces a la ficha se arman con `DetalleAdminService::url($inscripcion, $tipo, $ancla)` y los formularios de revisión mandan `beca` para volver a la misma pestaña.
- **Familia e hijos son dos tarjetas separadas** en la ficha (`id="familia"`: madre, padre y la suma de ingresos; `id="hijos"`: "Hijos del alumno (N)", con una subtarjeta por hijo numerada "Hijo 2 de 3"). En cada persona las fotos del DNI van **al final** de su tarjeta, después de todos los datos. **La madre, el padre y cada hijo son desplegables** (`<details>`, como los grupos de documentos) y arrancan cerrados: el resumen muestra quién es (nombre y DNI, o "Ausente"; en los hijos, "Hijo 2 de 3") y etiquetas con las fotos del DNI sin revisar, rechazadas o que faltan; para que arranquen abiertos, agregar `open` al `<details>` en `admin/inscripciones/show.blade.php`. Ojo: en esa vista usar `@php(...)` en una línea; un `@php ... @endphp` de varias líneas no compila bien ahí.
- **Las fotos del DNI van con la persona**, no en la lista de documentos: el DNI del alumno junto a sus datos, el de la madre y el padre en su tarjeta de familia y el de cada hijo en su fila de hijos (`<x-admin.dni>`, de `DetalleAdminService::dniPorPersona`). Se ven directo (la imagen, grande y al tocarla se agranda sobre la página; si fuera un PDF, dentro de un recuadro) y se aprueban o rechazan ahí mismo. El resto de los documentos sale en la lista, con el enlace **Ver** que abre el archivo en otra pestaña (sin miniaturas: se probaron y quedaban peor). El estado y los botones de revisión están en un solo lugar: `admin/inscripciones/_revision.blade.php`. Todo carga con `loading="lazy"` y por la misma ruta autenticada `/documentos/{id}`; los DNI aceptan imagen o PDF (`DocumentTypeSeeder`) y las imágenes se guardan siempre como JPG.
- El detalle es de solo lectura. Los documentos salen del mismo checklist que ve el alumno (`DocumentosService::pedidos`); "Ver" abre el archivo en otra pestaña por `/documentos/{id}`.
- La sección **"Familiares inscriptos"** (`DetalleAdminService::familiaresInscriptos`) lista otras inscripciones enviadas de la misma convocatoria y dice el vínculo en cada fila: **hermano o hermana** (comparten madre o padre: misma persona, que se reutiliza por DNI), **"Es su madre" o "Es su padre"** (la madre o el padre se inscribió como alumno) y **"Es su hijo o hija"** (este alumno figura como madre o padre en esa inscripción). Los hijos cargados del alumno no cuentan como inscripciones. El filtro "Hermanos" de los listados sigue mirando solo a los hermanos.
- Los ingresos son los declarados a mano: suman la familia presente (un ausente no suma) y el alumno.
### Historial de becas (años anteriores del alumno, solo para administración)

En el detalle de la inscripción (sección "Historial de becas") se ve, de la más nueva a la más vieja, qué becas le aprobaron o pidió en años anteriores y qué estudiaba. Junta **dos fuentes** en una sola lista (`FilaDelHistorial`):

- **Sitio viejo** (2023 a 2026): tabla `scholarship_history` (modelo `ScholarshipHistory`), una fila por DNI, año **en que cobró** y tipo de beca, solo aprobadas. Se carga una sola vez y no se toca más.
- **Sitio nuevo**: las otras inscripciones enviadas del mismo alumno (sale siempre de `inscriptions`; **no se copia** a la tabla del sitio viejo).

| Quiero cambiar... | Dónde |
|---|---|
| Qué columnas tiene la fila o de dónde sale cada dato | `app/Services/HistorialDelAlumnoService.php` (`filasDelSitioViejo`, `filasDelSitioNuevo`) y `app/Support/FilaDelHistorial.php` |
| Cómo se ve la tabla | `resources/views/admin/inscripciones/show.blade.php` (sección "Historial de becas") |
| Quién lo ve | el mismo permiso que el detalle (`ver_inscripciones`); el alumno nunca lo ve |

- El enlace con una persona es el **DNI** (`people.document_number` = `scholarship_history.document_number`). No hace falta chequear la fecha de nacimiento porque solo lo ven administradores.
- `year` es el año en que se **cobra** la beca. La convocatoria nueva tiene que cargarse con ese mismo criterio (la de 2027 es la que se cobra en 2027), así las filas viejas y nuevas quedan en el mismo eje.
- **La importación del sitio viejo ya se hizo (1/12/2026) y su código se borró** (un comando, un servicio y su test), porque era de uso único y no tiene más sentido mantenerlo. La tabla quedó cargada con 1.891 filas (1.022 personas) y en el servidor se cargó por SQL (phpMyAdmin). Si algún día hubiera que repetirla con otro dump, hay que escribirla de nuevo con estas reglas: se leían solo las `Aceptada` de `inscriptions_bkp`, `inscriptions` y `transport_inscriptions`; la clave era (DNI, año, tipo) y si se repetía se quedaba la fila con `updated_at` más nuevo.
- En el sitio viejo, `created_at` **no sirve** para saber el año (al renovar se copiaba el de la inscripción anterior). El año de cobro salía del `id` de `inscriptions_bkp`: del 1 al 375 es 2023, del 376 al 1216 es 2024 y de ahí en adelante es 2025; lo vigente (`inscriptions` y `transport_inscriptions`) es 2026.
- `backup` (JSON) guarda trabajo e ingresos del alumno, la madre y el padre, y la vivienda. No se muestra en pantalla: es solo respaldo. Si se quisiera mostrar, leerlo desde `ScholarshipHistory::$backup`.
- Tests: los del historial están en `tests/Feature/Admin/DetalleDeInscripcionTest.php` (usan `ScholarshipHistory::factory()`).

### Revisar documentos (aprobar o rechazar)
| Quiero cambiar... | Dónde |
|---|---|
| Qué pasa al aprobar o rechazar (campos, historial) | `app/Services/RevisionDocumentosService.php` |
| Quién puede revisar | permiso `revisar_documentos` (`UserPermission`, ruta en `routes/web.php`) + `DocumentPolicy::revisar` |
| Los botones y cómo se ve el estado | columna "Revisión" de `resources/views/admin/inscripciones/show.blade.php` |
| Reglas del motivo del rechazo | `app/Http/Requests/Admin/RejectDocumentRequest.php` |
| Lo que ve el alumno de la revisión | `DocumentRequestResource` (API) y `resources/js/lib/documentos.js` |

- Cada revisión guarda quién y cuándo (`reviewed_by`, `reviewed_at`), el motivo si se rechaza, y deja un evento `documento_revisado` en el historial (no visible para el alumno). Se puede cambiar de opinión.
- **Quién revisó y cuándo no se muestra en la ficha** (ni el historial de cambios del final): a quien revisa todos los días le sobra. Se consulta en Auditoría → pestaña "Historial de inscripciones" (permiso `ver_auditoria`: el superadmin, o un admin que lo tenga). El listado de inscripciones sí muestra la columna "Revisada por" a todos los admins. Tests: `RevisionDeDocumentosTest`, `RevisionDeCuentasTest`, `DetalleDeInscripcionTest` y `AuditoriaTest`.
- Un documento **aprobado** el alumno no lo puede reemplazar ni sacar (`DocumentosService::subir` y `quitar`, error 422; la pantalla esconde los botones). Uno **rechazado** sí: al subir el nuevo, el anterior se borra y el nuevo queda "sin revisar".
- Revisar un documento **no** cambia el estado de la beca ni avisa al alumno: pedirle correcciones es la acción "Incompleta" (sprint 7). Los permanentes (DNI) aprobados siguen valiendo en los años siguientes.
### Decidir una beca (aprobar, pedir correcciones, rechazar)
| Quiero cambiar... | Dónde |
|---|---|
| Qué pasa al decidir (campos, historial, mail al alumno) | `app/Services/DecisionService.php` |
| Qué estados se pueden decidir y cuáles piden observación | `ScholarshipStatus::decisiones()` y `pideObservacion()` |
| Quién puede decidir | permiso `decidir_becas` (`UserPermission`, ruta en `routes/web.php`) + `InscriptionScholarshipPolicy::decidir` |
| Validación (largo de los textos, observación obligatoria) | `app/Http/Requests/Admin/DecideScholarshipRequest.php` |
| El formulario y los tres botones | un bloque por beca, **al final** de `resources/views/admin/inscripciones/show.blade.php` (se decide después de revisar todo). Ahí se usa `@php(...)` de una línea: un `@php ... @endphp` en bloque lo confunde Blade con el de "Hermanos" |
| Lo que ve el alumno de la decisión | `InscriptionScholarship::observacionVisible()`, tarjeta de Mi panel (`HomeCardsService`) y cartel arriba de los pasos (`PasosService::observacionesDeCorreccion`) |
| El texto del mail | `app/Mail/EstadoDeInscripcionCambiado.php` |

- **Un solo formulario por beca, un clic:** el administrador escribe la observación (la lee el alumno; obligatoria al pedir correcciones o rechazar) y, si quiere, una **nota interna** que solo ve la administración (`inscription_scholarships.admin_note`), y toca el botón de la decisión.
- **Documentos rechazados y correcciones:** rechazar un documento **no avisa ni habilita nada** (solo lo marca). Al **pedir correcciones**, `DecisionService` agrega solo a la observación la lista de documentos rechazados con su motivo ("Documentos para corregir: ...", con el nombre de la persona si no es el alumno): un único mail con todo, y recién entonces el alumno puede reemplazarlos; con rechazados, la observación del administrador es opcional y lo que escriba se suma (`sinListaDeDocumentos` evita duplicar la lista al volver a guardar). **No se puede aprobar** una beca con documentos rechazados (error 422 → ventana de aviso); documentos sin revisar no impiden nada. La ficha avisa con un cartel y el botón Aprobar queda deshabilitado.
- **Marca "Corregida":** `inscription_scholarships.corrected_at` se completa en `EnvioService::enviar` cuando el alumno reenvía una beca que estaba "incompleta", y se borra al volver a decidir (`DecisionService`). No es un estado: se muestra como etiqueta en el listado (filtro `corregida=si`), un contador en el inicio del panel (`ResumenAdminService`) y un cartel en la ficha. El signo **!** del listado (`BandejaService`, `hay_rechazados`) marca las inscripciones en revisión con documentos rechazados a las que todavía falta pedirles correcciones.
- **Quién revisó se guarda solo** (`decided_by`, `decided_at`): no hay que "tomar" ni "atender" la inscripción. El listado muestra la columna "Revisada por".
- Se puede volver a decidir; vale la última. Cada decisión deja un evento en el historial (`beca_decidida` o `cambios_pedidos`) y le llega un mail al alumno. Si el administrador guarda de nuevo cambiando solo la nota interna, no se repite el evento ni el mail.
- Con **"Pedir correcciones"** (`incompleta`) el alumno vuelve a poder editar, aunque la convocatoria esté cerrada; no puede tocar los documentos ya aprobados. Al reenviar vuelve a `en_revision` y la observación vieja deja de mostrarse.
- La nota interna **nunca** llega al alumno (ni a la API, ni al mail, ni a su panel).
### Filtros del listado de inscripciones
| Quiero cambiar... | Dónde |
|---|---|
| Agregar o cambiar un filtro | `app/Services/BandejaService.php` (`aplicarFiltros`) y `app/Http/Requests/Admin/InscriptionListRequest.php` |
| Qué es "renovación" y qué son "hermanos" | `Inscription::scopeRenovacion` y `Inscription::scopeConHermanos` |
| Los botones de estado con cantidades y el formulario | `resources/views/admin/inscripciones/index.blade.php` |
| La búsqueda por nombre, DNI o CUIL | `Person::scopeBuscar` (la usan los tres listados) |

- Los filtros viajan en la URL (GET), así que un listado filtrado se puede guardar o compartir.
- **Renovación** = el alumno tuvo una beca aprobada en otra convocatoria (la misma regla que decide qué documentos se piden). **Hermanos** = otra inscripción enviada, de la misma convocatoria, que comparte madre o padre (los hijos no cuentan).
- "Completas" del sitio viejo no existe: el envío exige todo lo obligatorio.

### Borradores y "no inscriptos"
| Quiero cambiar... | Dónde |
|---|---|
| Quién ve los borradores y quién puede habilitarlos | permisos `ver_borradores` y `habilitar_borradores` (`UserPermission`; por defecto solo el superadmin) |
| Qué se lista y el texto que recibe el alumno al habilitarlo | `app/Services/BorradoresService.php` (`TEXTO_HABILITACION`) |
| A quién se considera "no inscripto" | `app/Services/NoInscriptosService.php` |
| Las pantallas | `resources/views/admin/borradores/index.blade.php` y `resources/views/admin/no-inscriptos/index.blade.php` |

- **Habilitar un borrador** lo pasa a `incompleta` (es lo mismo que pedir correcciones, así que usa `DecisionService`): el alumno vuelve a poder editar aunque la convocatoria esté cerrada, y al reenviar pasa a revisión. Le llega un mail.
- Del borrador **no se muestran los datos** (solo nombre, DNI y beca): la administración trabaja con lo enviado. Quien nunca empezó no tiene borrador, así que no se puede habilitar.
- **No inscriptos** = alumnos registrados, con email verificado y cuenta habilitada, sin ninguna beca pedida en la convocatoria actual (quien se dio de baja de todo también figura). Lo ve quien tiene `ver_inscripciones`.
### Cuenta de cobro (la carga el alumno después de la aprobación)
| Quiero cambiar... | Dónde |
|---|---|
| Quién puede ser titular y qué datos se le piden | `app/Services/CuentaDeCobroService.php` (`titulares`) |
| Qué se guarda y cómo (cuenta, imagen, historial) | `CuentaDeCobroService::guardar` |
| Los datos que se piden del titular si no está cargado (DNI, CUIL, nombre, apellido y fecha de nacimiento) | `CuentaDeCobroService::DATOS_DEL_TITULAR`, `PaymentAccountRequest`, y los dos formularios (`student/account/edit.blade.php`, `admin/cuentas/cargar.blade.php`). Si el titular ya existía en el sistema, la fecha tiene que coincidir (`IdentificacionDePersonasService`) |
| Reglas del formulario | `app/Http/Requests/Inscription/PaymentAccountRequest.php` |
| Validación del CBU (22 dígitos, `014`, verificadores) | `app/Rules/Cbu.php` y `config/becas.php` → `cuenta.prefijo_cbu` |
| Formatos de la imagen y cuánto se achica | tipo de documento `cbu_image` (`DocumentTypeSeeder`) y `config/becas.php` → `cuenta.imagen_lado_max` |
| Quién puede entrar | `InscriptionPolicy::cargarCuenta` (tiene que haber una beca `aprobada`) |
| Pantalla y JavaScript | `resources/views/student/account/edit.blade.php`, `resources/js/pages/cuenta.js`; API `POST /api/payment-account` |
| El aviso de "Mi panel" | `resources/views/student/panel.blade.php` (arma los datos `CuentaDeCobroService::paraElPanel`) |
| Revisión por la administración (CBU junto a la imagen, verificar o rechazar) | `app/Services/RevisionCuentasService.php`, `app/Http/Controllers/Admin/PaymentAccountController.php`, `resources/views/admin/cuentas/show.blade.php` |
| Qué ve el admin sin el permiso (solo últimos 4 dígitos) | `CuentaDeCobroService::resumenParaAdmin` y el bloque "Cuenta de cobro" de `resources/views/admin/inscripciones/show.blade.php` |
| El mail de aprobación (pide cargar la cuenta) | `app/Mail/EstadoDeInscripcionCambiado.php` (`textos()` y `hayQueCargarLaCuenta()`) y `resources/views/emails/estado-de-inscripcion.blade.php` |
| Listado "aprobadas sin cuenta" (a quién reclamarle el CBU) | `app/Services/AprobadasSinCuentaService.php`, `app/Http/Controllers/Admin/ApprovedWithoutAccountController.php`, `resources/views/admin/aprobadas-sin-cuenta/index.blade.php` |
| La exportación de cuentas (CSV para el sistema de subsidios): qué columnas y qué filas | `app/Services/ExportacionCuentasService.php` (`columnas()`, `cabeceras()`, `consulta()`; **las columnas dependen de la beca**: con `beca=study` lleva año y ciudad donde estudia y el estado de Estudio; con `beca=transport`, el valor del pasaje y el estado de Transporte; sin beca o con `ambas`, las de Estudio y el estado de las dos) |
| La pantalla y la descarga de la exportación | `Admin\AccountExportController`, `resources/views/admin/exportar-cuentas/index.blade.php`; permiso `UserPermission::ExportarCuentas` |
| Que el admin cargue la cuenta por el alumno | `Admin\PaymentAccountController::create/store`, `app/Http/Requests/Admin/LoadAccountRequest.php` (reusa las reglas de `PaymentAccountRequest`), `resources/views/admin/cuentas/cargar.blade.php`, `InscriptionPolicy::cargarCuentaDelAlumno` y el permiso `UserPermission::CargarCuentas` |
| Quién puede ver el CBU entero y la imagen | permiso `UserPermission::VerCuentas`; `InscriptionPolicy::verCuenta`; `DocumentosService::puedeVerComoAdministrador` (la imagen) |

- **Una sola cuenta por inscripción**, sirve para todas las becas aprobadas (`inscriptions.payment_account_id`). Cambiarla crea una cuenta nueva y conserva la anterior con su imagen.
- El titular es el alumno, su madre o su padre (o tutora o tutor). Si no está cargado (por ejemplo un alumno mayor de Transporte que cobra en la cuenta de su madre) o le falta un dato, se piden DNI, CUIL, nombre y apellido en la misma pantalla; a quien no estaba se lo guarda como madre o padre (`FamiliaService::cargarComoTitular`). A quien ya tenía datos no se le pisa nada: solo se completa lo que faltaba. Una madre o un padre marcado como ausente no aparece.
- Un alumno **menor** con Transporte (y sin Estudio aprobada) no puede ser el titular: `ScholarshipType::cuentaDebeSerDeProgenitorSiEsMenor`.
- La imagen del CBU es una captura del home banking o de Cuenta DNI, para chequear el número si falla un pago. Es un documento de la persona titular (tipo `cbu_image`, `inscription_id` vacío), en el disco privado y con la descarga de siempre (`/documentos/{id}`). No es un requisito de envío ni está en el checklist.
- El CBU se guarda cifrado (cast `encrypted`), no sale en JSON y en pantalla se ven solo sus últimos cuatro dígitos. El historial registra quién cargó la cuenta (`cuenta_cargada`), nunca el número.
- Hay que correr `db:seed` en cada entorno para que exista el tipo de documento `cbu_image` (es idempotente).
- **Revisión por la administración:** el alumno puede equivocarse al tipear el CBU (los dígitos verificadores atrapan casi todo, no todo). La revisión es **a pedido**, cuando hay un reclamo o falla un pago: son 300 becas o más y nadie las revisa una por una. Una persona con el permiso `ver_cuentas` compara el CBU escrito con la imagen y la **verifica** o la **rechaza con motivo** (`payment_accounts.status`: `pendiente`, `verificada`, `rechazada`, con quién y cuándo). Una cuenta cargada, o cambiada, siempre arranca `pendiente`. Si se rechaza, el alumno ve el motivo en Mi panel y en `/cuenta`, y la vuelve a cargar (la rechazada queda guardada). **Verificar NO es un requisito: las cuentas sin verificar también pasan al sistema de subsidios** (la exportación y la API no filtran por `status`, salvo para dejar afuera las `rechazadas`, que el alumno tiene que volver a cargar).
- **Cartel de la cuenta en Mi panel:** si la cuenta fue rechazada, el cartel se pinta de rojo (borde, fondo, ícono de aviso, `role="alert"` y el botón con la variante `danger` de `x-ui.button`) para que el alumno note que tiene que volver a cargarla; si no, queda con el estilo normal. Está en `resources/views/student/panel.blade.php`. Tests: `RevisionDeCuentasTest`.
- **Carga por la administración:** para el alumno que no puede hacerlo solo, un administrador con el permiso `cargar_cuentas` la carga desde el detalle de la inscripción. Es el mismo servicio (`CuentaDeCobroService::guardar`) y las mismas reglas que cuando la carga el alumno; hace falta una beca aprobada. Queda `pendiente` (sin verificar), `created_by` es el administrador y el historial (`cuenta_cargada`) dice que la cargó la administración. Por ser un permiso sensible (cambia a dónde se paga), solo lo trae el superadmin: darlo a un admin se hace como con `ver_cuentas`.
- **Exportación para el sistema de subsidios:** el permiso `exportar_cuentas` (solo el superadmin por defecto: el archivo lleva todos los CBU en claro) da acceso a `/admin/exportar-cuentas`, que descarga un CSV (UTF-8 con BOM, separado por `;`) con una fila por inscripción con beca aprobada y cuenta vigente, **verificada o no**; no van las rechazadas, las inscripciones sin cuenta ni las cuentas viejas. Cada descarga queda en la auditoría (quién, cantidad de filas y beca), sin datos del alumno. El formato lo arma `CsvService`, que protege contra fórmulas de Excel (un `=` o `@` al inicio recibe un apóstrofe). Ojo: Excel deforma un CBU de 22 números (lo muestra como `1,4E+21`); para verlo hay que importarlo marcando esa columna como Texto, y para cargarlo en el otro sistema usar el archivo tal cual se descargó. Cuando se haga la API, tiene que usar el mismo servicio (`ExportacionCuentasService`).
- **Permiso `ver_cuentas`:** da acceso al CBU completo, a la imagen y a verificar o rechazar. Lo trae solo el superadmin; el admin común ve titular y últimos 4 dígitos y la imagen le da 404. Cada vez que alguien abre la pantalla del CBU entero queda un evento `cuenta_consultada` (quién y cuándo, sin el número). Para dárselo a un admin: Usuarios → Permisos (ver "Usuarios del panel").
- **Seguridad del CBU, qué lo protege y qué se necesita al publicar:**
  - *En tránsito*: lo protege HTTPS (el CBU viaja en el cuerpo del `POST`, nunca en la URL). **En producción el sitio tiene que servirse solo por HTTPS.** No se cifra en el navegador: el servidor necesita el número en claro para validarlo y para exportarlo.
  - *En reposo*: el cast `encrypted` lo guarda cifrado con la `APP_KEY`. **Si se pierde la `APP_KEY` se pierden todos los CBU**: guardarla en un lugar seguro, aparte de los backups de la base. No cambiarla en producción una vez que haya cuentas cargadas (habría que re-cifrarlas).
  - La **imagen del CBU no se cifra en el disco**: está en el disco privado y solo se sirve con permisos. Si se quiere más protección, habría que cifrar el archivo (y descifrarlo al mostrarlo).

### Auditoría (quién hizo qué)
Tabla `audit_logs` (modelo `AuditLog`): un registro por hecho, con quién lo hizo (`actor_id`), qué pasó (`event`), sobre quién o qué (`subject_type` y `subject_id`) y el detalle (`data`, JSON). **Nunca se modifica ni se borra** (el modelo lo impide). Se consulta en `/admin/auditoria` (permiso `ver_auditoria`, que se da por usuario).

| Si querés cambiar... | Tocá |
|---|---|
| Qué hechos existen y cómo se llaman | `app/Enums/AuditEvent.php` (`case` + `label()`) |
| Asentar un hecho | `AuditoriaService::registrar($evento, $actor, $sujeto, $datos)` |
| Cómo se explica cada hecho en palabras | `AuditoriaService::describir()` |
| Los filtros y el listado | `AuditoriaService::listar`, `AuditListRequest`, `resources/views/admin/auditoria/index.blade.php`, `Admin\AuditController` |
| El historial de las inscripciones (pestaña aparte: quién revisó un documento, decidió una beca, miró una cuenta...) | `AuditoriaService::listarHistorialDeInscripciones`, `InscriptionHistoryListRequest`, `resources/views/admin/auditoria/inscripciones.blade.php`; las pestañas, en `auditoria/_pestanas.blade.php` |
| Los nombres cortos de lo que se audita (`user`, `call`) | `Relation::morphMap` en `AppServiceProvider` |

**Para auditar un hecho nuevo:** agregar el `case` en `AuditEvent` (con su `label()`), llamar a `registrar()` en el servicio donde ocurre (dentro de la misma transacción que el cambio, así queda todo o nada) y sumar su explicación en `describir()`. Si el hecho es sobre un modelo nuevo, agregarlo al `morphMap`. No hace falta migración. **En `data` nunca van datos personales de los alumnos** (ni nombres, ni DNI, ni CBU): solo ids, roles, fechas, cantidades y filtros. Se asienta lo que cambia algo importante o descarga datos; no las consultas comunes. Un cambio que no cambia nada, no se asienta. Tests: `tests/Feature/Admin/AuditoriaTest.php`. La historia de cada inscripción es aparte (`inscription_events`): se guarda igual, pero **solo se muestra en la pestaña "Historial de inscripciones"** de esta pantalla, no en la ficha. Para registrar un evento nuevo de una inscripción: `InscriptionEventType` (con su `label()`) y asentarlo donde ocurre; aparece solo en esa pestaña.

### Panel de administración: exportaciones (Excel y CSV)

| Si querés cambiar... | Tocá |
|---|---|
| El informe de inscripciones (Excel): columnas y filtros | `app/Services/ExportacionInscripcionesService.php` (`columnas()`, `cabeceras()`, `consulta()`; **las columnas dependen de la beca**: con `beca=study` lleva año y ciudad donde estudia y el estado de Estudio; con `beca=transport`, el valor del pasaje y el estado de Transporte; sin beca o con `ambas`, las de Estudio y el estado de las dos) y `app/Http/Requests/Admin/ExportInscriptionsRequest.php` (filtros que acepta) |
| Su pantalla y su descarga | `Admin\InscriptionsExportController`, `resources/views/admin/exportar-inscripciones/index.blade.php` |
| El botón "Descargar Excel" de los listados de Estudio y de Transporte | `resources/views/admin/inscripciones/index.blade.php` (arriba, junto a los botones de estado). Baja el mismo informe con `beca` y el `estado` elegido; **no aplica** el buscador ni los otros filtros del listado (la exportación solo filtra por beca, estado y cuenta). Test: `ListadoDeInscripcionesTest` |
| La exportación de "aprobadas sin cuenta" (Excel, las mismas filas y filtros del listado) | `AprobadasSinCuentaService::CABECERAS` y `filas()`; `Admin\ApprovedWithoutAccountController::export` |
| La exportación de cuentas (CSV con CBU, para el sistema de subsidios) | `ExportacionCuentasService` (ver "Cuenta de cobro") |
| El formato de los archivos de Excel | `app/Services/XlsxService.php` (librería `openspout/openspout`; títulos en negrita, primera fila fija, filtros, anchos) |
| El formato del CSV | `app/Services/CsvService.php` (UTF-8 con BOM, separador `;`) |

**Para agregar una exportación nueva:**
1. Un servicio con `CABECERAS`, `consulta()` (qué filas entran) y `filas()` (un `Generator` con `lazyById`, para no cargar todo en memoria). Las filas son listas de textos crudos: el formato de salida se ocupa de que Excel no los ejecute como fórmulas.
2. Un controller con `download` que asiente la descarga en la auditoría (`AuditoriaService::registrar` con un `AuditEvent` propio; quién y cuántas filas, **sin datos del alumno**) y devuelva `XlsxService::descargar(...)` (o `CsvService::descargar(...)`).
3. La ruta en el grupo de `routes/web.php` con el permiso que corresponda (si el archivo lleva datos personales o de cobro, pensar si alcanza con `ver_inscripciones` o conviene un permiso propio).
4. Un test que baje el archivo y lo lea de vuelta con `Tests\Concerns\LeeExcel` (para el CSV, ver `ExportacionDeCuentasTest`).

**Reglas:** informes que lee una persona → Excel; CSV solo cuando otro sistema lo importa (hoy, las cuentas). **El CBU no va en ningún archivo salvo la exportación de cuentas.** En el Excel toda celda se escribe como texto (el DNI no pierde ceros y un `=` no es una fórmula). Los informes salen de la convocatoria actual y de inscripciones **enviadas** (nunca borradores).

### Usuarios del panel (registrar administradores, roles y permisos)
Pantalla `/admin/usuarios`, permiso `gestionar_usuarios` (solo el superadmin). `Admin\UsersController` es delgado: toda la lógica y las reglas están en `app/Services/GestionDeUsuariosService.php`.

| Si querés cambiar... | Tocá |
|---|---|
| Los datos que se piden al registrar un administrador | `Http/Requests/Admin/StoreUserRequest.php` y `resources/views/admin/usuarios/create.blade.php` |
| Qué pasa al registrarlo (clave al azar que nadie conoce + mail `AltaDeAdministracion` con el enlace para elegir la suya: usa el token y la ruta de "restablecer contraseña" de Laravel) | `GestionDeUsuariosService::crear` y `enviarEnlaceDeClave`; texto del mail en `resources/views/emails/alta-de-administracion.blade.php` |
| El botón **Reenviar enlace** de la fila (solo para quien es de la administración, está habilitado y nunca entró; un reenvío por minuto; queda en la auditoría) | `GestionDeUsuariosService::reenviarEnlace` / `puedeReenviarEnlace`, ruta `admin.usuarios.reenviar-enlace` |
| Quién puede cambiar a quién (las reglas de abajo) | `GestionDeUsuariosService` (`motivoDeBloqueo`, `verificar...`); si una falla lanza `UserChangeNotAllowedException` y el controller muestra el mensaje |
| El listado, el buscador y los filtros | `GestionDeUsuariosService::listar`, `UserListRequest`, `resources/views/admin/usuarios/index.blade.php` |
| El nombre y la descripción de un permiso, y si se puede dar suelto | `UserPermission::label()`, `descripcion()`, `esSensible()` y `asignables()` |
| La pantalla de permisos sueltos | `UsersController::editPermissions/updatePermissions`, `UpdateUserPermissionsRequest`, `resources/views/admin/usuarios/permisos.blade.php` |

**Reglas que hay que mantener** (todas con test en `tests/Feature/Admin/GestionDeUsuariosTest.php`, `PermisosDeUsuariosTest.php` y `tests/Feature/AdministracionSinInscripcionesTest.php`):
- Un solo rol por persona (`syncRoles`). Al volver a alguien alumno se le sacan también los permisos sueltos.
- Nadie cambia su propio rol, sus permisos ni se deshabilita a sí mismo, y nunca puede quedar el sistema sin un superadmin habilitado.
- Solo un superadmin da o quita el rol de superadmin y da permisos sueltos, aunque el permiso `gestionar_usuarios` se le dé a otro.
- **Un administrador no puede tener inscripciones ni inscribirse** (podría aprobarse a sí mismo): `User::tieneInscripciones()` bloquea la promoción (cuenta también las de otras convocatorias y las dadas de baja) y `User::tieneRolDeAdministracion()` bloquea `InscriptionService::enroll` y hace que no entren a Mi panel (van directo al panel de administración; no hay "Volver al sitio").
- **Quien administra tiene nombre y apellido** (viven en `people`). Registrado desde el panel, se piden siempre; si alguien se registró solo como alumno y nunca los completó, `cambiarRol` los exige para darle un rol de administración (`faltaElNombre()`; el cambio de rol se hace en un modal por fila, `cambiar-rol-{id}` en `usuarios/index.blade.php`, que muestra los dos campos solo en ese caso) y los guarda en su persona. Si ya los tenía, no se tocan. Test: `test_para_dar_un_rol_de_administracion_a_quien_no_tiene_nombre_hay_que_cargarlo`. En los tests, `User::factory()->admin()/superadmin()` ya crea la persona con nombre; un alumno de fábrica no.
- Los permisos sueltos **se suman** a los del rol, solo a administradores. Lo que el rol ya trae se ve pero no se saca (para eso hay que cambiar de rol).
- Cada cambio queda en la auditoría (ver "Auditoría"), con ids y roles/permisos, sin datos personales.

**Para agregar un permiso que se pueda dar suelto:** el `case` en `UserPermission` (seguir el comentario del archivo) con su `label()` y `descripcion()` (y `esSensible()` si toca el CBU). Aparece solo en la pantalla de permisos; no hace falta tocar la vista. Si no debe poder darse suelto, sumarlo a la exclusión de `asignables()`.

### Personas (buscar a cualquiera y corregir un nombre, una fecha o el DNI)
Pantalla de Sistema para quien atiende reclamos (permiso `gestionar_personas`, por usuario: no lo trae ningún rol salvo el superadmin). Sirve, sobre todo, para este caso: un alumno cargó mal la fecha de nacimiento de su madre y ella no puede registrarse porque no coincide. La administración busca su DNI, ve qué fecha figura y la corrige.

| Quiero cambiar... | Dónde |
|---|---|
| La búsqueda (qué campos busca, cuántas por página) y qué se muestra de dónde aparece | `app/Services/GestionDePersonasService.php` (`buscar`, `apariciones`) |
| Qué datos se pueden corregir | `GestionDePersonasService::CAMPOS_CORREGIBLES` y `app/Http/Requests/Admin/UpdatePersonRequest.php` |
| Cómo se corrige un DNI mal escrito (cuándo puede la propia persona, qué mensajes, qué se borra) | `app/Services/CambioDeDniService.php`; el pedido, `Http/Requests/ChangeDniRequest.php` |
| Las pantallas | `resources/views/admin/personas/index.blade.php` y `ver.blade.php`; controller `Admin/PeopleController.php`; rutas en `routes/web.php` (`/admin/personas`) |

Reglas: sin escribir (3 caracteres o más) no se lista a nadie; solo se corrige a quien **no tiene cuenta** (los datos de quien tiene cuenta son suyos); el DNI se cambia en su propia sección (`CambioDeDniService::corregirPorAdministracion`), también para quien tiene cuenta, y no deja repetirlo; no se muestran domicilio ni teléfono; el nombre del alumno y el enlace a la inscripción salen solo con el permiso `ver_inscripciones` y en las ya enviadas (los borradores no). Cada corrección queda en la auditoría (`AuditEvent::PersonaCorregida`) con el número de la persona y **qué** datos se corrigieron, nunca los valores. Tests: `tests/Feature/Admin/PersonasTest.php`.

### Corregir el DNI (la persona o la administración)
El DNI es único y lleva su CUIL asociado, pero **los vínculos (familiares, inscripciones) son por id de persona**: cambiarlo no los rompe. Hay dos caminos, ambos en `app/Services/CambioDeDniService.php`:

| Quién | Dónde | Reglas |
|---|---|---|
| **La propia persona** | Perfil, tarjeta "Tu DNI" (`ProfileController::updateDni`, ruta `profile.dni.update`, con límite de intentos) | Solo si **no envió ninguna inscripción** ni figura como familiar en una enviada (`puedeCambiarElPropio`). Si el DNI ya lo tiene otra persona, el mensaje es genérico (no revela qué DNI existen) |
| **La administración** | Personas → "Corregir el DNI" (`Admin/PeopleController::updateDni`, ruta `admin.personas.dni`, permiso `gestionar_personas`) | En cualquier momento y también si tiene cuenta. Si el DNI ya lo tiene otra persona, avisa cuál (n.º). **El DNI de una cuenta de administración (administrador o superadmin) lo cambia solo un superadmin** (`CambioDeDniService::puedeCorregirPorAdministracion`; el servidor lo exige y la ficha oculta el formulario). En el buscador esas cuentas llevan una etiqueta con su rol (`User::rolDeAdministracion`) |

El CUIL lleva el DNI adentro, así que acompaña al cambio: **la administración escribe el CUIL nuevo junto con el DNI** (`Admin\ChangePersonDniRequest`: obligatorio si la persona ya tenía CUIL, opcional si no, y tiene que coincidir con el DNI nuevo; la regla `Cuil` acepta un tercer dato para decir "el DNI nuevo" en el aviso). Cuando la corrige **la propia persona**, el CUIL se borra y lo vuelve a cargar ella en "Tus datos". Se audita (`AuditEvent::DniCambiado`: quién y por qué camino, sin los números). Para cambiar cuándo puede hacerlo la persona, `puedeCambiarElPropio`. Tests: `tests/Feature/CambioDeDniTest.php`.

### Dar un permiso a un usuario o a un rol
- **A un rol, para siempre:** `UserPermission::paraRol()`. Después, `db:seed --class=RoleSeeder` en cada entorno.
- **A un usuario suelto:** lo da el superadmin desde Usuarios → Permisos (ver "Usuarios del panel"). Por código: `$usuario->givePermissionTo(UserPermission::X->value)`.

### Seguridad: rutas, cabeceras, límites y la prueba de punta a punta
- **Agregar una pantalla del panel:** va dentro del grupo de `/admin` de `routes/web.php`, con su propio permiso (`permission:...`, ver `App\Enums\UserPermission`). `tests/Feature/SeguridadDeRutasTest.php` falla si una ruta de `/admin` no exige entrar al panel y un permiso propio, si una ruta con sesión no exige el mail verificado, o si una ruta se abre sin sesión y no está en su lista `PUBLICAS` (esa lista es corta a propósito: pensar dos veces antes de sumar una). También falla si el rol de alumno trae algún permiso, o si el de administrador trae uno de los de Sistemas (cobro, usuarios, auditoría...).
- **Siempre verificar que el recurso sea del usuario** (Policy o consulta acotada a su persona) antes de operar. Los documentos se sirven solo por `DocumentController` (`DocumentosService::puedeVer` / `puedeVerComoAdministrador`), nunca por una URL pública.
- **Cabeceras de seguridad:** `app/Http/Middleware/SecurityHeaders.php` (no se puede embeber el sitio en otro, `nosniff`, referrer, permisos del navegador y HSTS en HTTPS). Se registra en `bootstrap/app.php`. Para sumar o cambiar una, la lista `CABECERAS`; test en `tests/Feature/CabecerasDeSeguridadTest.php`.
- **Límites de intentos** (`RateLimiter::for` en `AppServiceProvider`): `register`, `contact` y `password-reset` (por IP y por email); el del ingreso está en `LoginRequest`. Al agregar un formulario público que manda mails o crea cuentas, ponerle uno.
- **Cambiar el email desde el perfil** pide la clave actual (`ProfileUpdateRequest`), deja el email como no verificado y manda el enlace de verificación al email nuevo (`ProfileController::update`). Tests: `tests/Feature/ProfileTest.php`.
- **"Olvidé mi clave"** responde siempre lo mismo exista o no la cuenta (no se puede averiguar qué emails están registrados). No volver a mostrar el error de "no encontramos ese email".
- **Prueba de punta a punta:** `tests/Feature/FlujoDePuntaAPuntaTest.php` recorre por HTTP el trámite completo de Estudio (registro, mail, pasos, documentos, envío, revisión, aprobación, cuenta, exportaciones) y el de Transporte de un menor, y comprueba que otro alumno no ve nada ajeno. Si se cambia un paso del formulario, actualizar ahí sus datos.

### Registro de alumnos (y la fecha de nacimiento)
El registro (`RegisterRequest` → `UserRegistrationService::register`) pide DNI, **fecha de nacimiento**, email y clave, y crea el usuario con rol `member` y su persona. La fecha es lo que impide que alguien vea los datos precargados de otra persona, o se quede con su registro, solo por saber su DNI.

- **Si el DNI ya estaba cargado** (por un familiar, sin cuenta), la fecha tiene que coincidir con la que figura (`UserRegistrationService::fechaCoincide`); si no, no se crea nada y el aviso es genérico ("No pudimos validar tus datos…"), sin decir qué falló. Se comprueba en `RegisterRequest::after()`, antes de crear. Si la persona cargada no tenía fecha, se completa con la que escribe.
- **El límite de intentos** (`throttle:register`, 10 por hora por IP) es lo que impide ir probando fechas.
- La fecha se guarda en `people.birth_date` y el formulario "Tus datos" la muestra ya cargada (se puede corregir ahí si se escribió mal: de ella depende si el alumno es menor de edad).
- Los administradores que se registran desde el panel no la piden (`UserRegistrationService::register` la acepta opcional).
- El mail de contacto del aviso sale de `config/becas.php` (`mails.contacto`). Tests: `tests/Feature/Auth/RegistrationTest.php`.

### Agregar un campo a un formulario
Migración nueva → `$fillable` del modelo → `FormRequest` (validación) → la vista → la factory → un test.

### Cambiar textos, imágenes o colores de las tarjetas
`config/becas.php` → `cards` (título, etiqueta, tono e ícono de fondo; las imágenes ya no están ahí, ver abajo). Los estados ("Abre el...", "Ver estado") salen de `HomeCardsService` y `ScholarshipStatus`.

- **El aspecto de la tarjeta lo da el estado de la inscripción**, no la beca. Está en una tabla en `config/becas.php` → `aspecto_por_estado`: una fila por estado (`sin_iniciar`, `borrador`, `en_revision`, `incompleta`, `aprobada`, `rechazada`, `retirada`) y una clave por pieza: `borde`, `header` (fondo `-50` y texto `-800` del color del borde), `icono` (un archivo de `components/icons/`), `titulo` y `detalle` (el encabezado con el estado). `ScholarshipStatus::aspecto($estado)` devuelve la fila y `scholarship-cards.blade.php` se la pasa a `x-ui.scholarship-card` en la prop `aspecto`.
  - *Cambiar un color o un texto:* el valor de esa pieza en esa fila.
  - *Cambiar otra pieza (el botón, por ejemplo):* agregar la clave en **todas** las filas y usar `$aspecto['clave']` en `ui/scholarship-card.blade.php`. No hace falta tocar PHP.
  - *Un ícono nuevo:* un archivo en `resources/views/components/icons/` (svg con `fill="currentColor"` y `{{ $attributes }}`, como los que hay) y su nombre en `icono`.
  - Las clases van **completas** (`bg-sky-50`): Tailwind no detecta las armadas con variables. Después de cambiarlas, `npm run build`.
- **Favicon:** `<x-favicon />` dentro del `<head>` de cada layout (`app`, `guest`, `admin` y `error-page`). Los archivos (`favicon.svg`, `favicon.ico`, `favicon-96x96.png`, `apple-touch-icon.png`, `site.webmanifest` y `web-app-manifest-*.png`) están en `public/` y salen de realfavicongenerator.net a partir de `logo.svg`. Para cambiar el dibujo: generarlos de nuevo y pisarlos (no subir el .zip).
- **Logos:**
  - *El del sitio* (el 3A blanco sobre degradé azul municipal → índigo, con "BecasTresArroyos"): `public/logo.svg`, que dibuja `components/brand-logo.blade.php` en el menú, el pie, el ingreso y las pantallas de error. Es también el archivo que se sube a realfavicongenerator.net.
  - *Los oficiales del pie* (Municipalidad y Honorable Concejo Deliberante): `public/img/footer-municipalidad.png` y `public/img/footer-concejo.png`, en la franja blanca de `layouts/footer.blade.php` (ahí también la leyenda y el alto de cada uno). Son los PNG originales recortados, sin el margen blanco; si se cambian por otros, recortarlos igual.
  - *El de los mails*: `public/img/logo-mail.png` (el logo oficial de la Municipalidad + Honorable Concejo Deliberante, PNG con fondo transparente de 560 px de ancho, que se muestra a 280), usado por `vendor/mail/html/header.blade.php`. Es PNG porque Gmail y Outlook no muestran SVG. Para cambiarlo, pisar ese archivo con otro de proporción parecida.
- **El cursor de manito** (Tailwind 4 ya no lo pone solo en los botones) se define una vez en `resources/css/app.css`, en una regla `@layer base` para botones, `role="button"`, `<summary>`, selects, casillas y archivos; los deshabilitados muestran el cursor de "no permitido". Para un elemento clickeable que no sea ninguno de esos (ej. un `<div onclick>` sin `role="button"`), agregarle `cursor-pointer`.
- **La ilustración de la tarjeta es un SVG por beca (y uno para el seguimiento), el mismo en todos los estados**: `resources/views/components/ilustraciones/{clave}.blade.php`, donde `{clave}` es la de `cards` (`study`, `transport`, `follow_up`). `HomeCard::ilustracion()` lo elige. El estado solo cambia **cómo se ve**: la pieza `ilustracion` de `aspecto_por_estado` lleva clases de filtro de Tailwind (hoy `grayscale-[60%] opacity-80` en `sin_iniciar`; en los demás, vacío). Para una beca nueva: un archivo con el SVG (con `viewBox`, `preserveAspectRatio="xMidYMid slice"` y `{{ $attributes }}` en la etiqueta `<svg>`, sin `class`: el tamaño lo pone la tarjeta) y **un `id` de degradé que no se repita en la página** (por ejemplo `g-{clave}`).
- **La observación de la Oficina de Becas en la tarjeta** (el cuadro cambia de color con el estado: piezas `observacion` y `observacion_titulo` de `aspecto_por_estado`; hoy naranja en incompleta) se corta en `config/becas.php` → `observacion_en_tarjeta` caracteres (con "Ver completa en el formulario") **solo cuando el botón de la tarjeta lleva al formulario**, que la muestra completa (`marco.blade.php`, hoy solo en "incompleta"). En los estados sin formulario adonde ir (rechazada, aprobada) se muestra entera: no hay otro lugar donde leerla. Test: `UiComponentsTest::test_la_observacion_se_corta_en_la_tarjeta_solo_si_el_formulario_la_muestra_completa`.
- El `tone` de `config/becas.php` → `cards` es solo el color de reserva del borde cuando la tarjeta no recibe `aspecto`. La tarjeta ya no lleva el ícono grande de fondo, y la etiqueta es siempre del mismo color.
- Tests: `UiComponentsTest::test_el_borde_de_la_tarjeta_depende_del_estado_y_no_de_la_beca` y `test_el_encabezado_de_la_tarjeta_muestra_el_estado_con_su_icono_y_su_detalle`.

### Pantallas de error
Las páginas de error (404, 403, 429, 500...) están en `resources/views/errors/`, una por código, todas sobre el componente `resources/views/components/error-page.blade.php` (el diseño: cabecera, la ilustración a la izquierda —`components/illustrations/error.blade.php`, la misma para todas— y a la derecha el título con el código, el mensaje y los botones; el código, el título, el mensaje y los botones cambian por pantalla). Laravel las usa solo según el código HTTP, así que no hay que registrar nada. Para **cambiar el diseño de todas**, se toca `error-page.blade.php`; para **cambiar el texto de una**, su archivo. Para **agregar otra** (por ejemplo 405), copiar `404.blade.php` y cambiar el código y los textos; las que no tienen archivo propio usan `4xx.blade.php` o `5xx.blade.php`. El componente es una página completa e independiente de `layouts.app` (no usa sesión ni base de datos: un error puede venir de ahí) y no debe mostrar detalles técnicos. Para verlas en tu máquina (APP_ENV=local): `/errores/404`, `/errores/429`, `/errores/500`, etc. (ruta que solo existe en local). Con `APP_DEBUG=true`, los errores 500 reales muestran la pantalla de depuración de Laravel y no la nuestra; las demás sí. Tests: `tests/Feature/PantallasDeErrorTest.php`.

### Destinatario del formulario de contacto
El mail de la oficina es **uno solo**: `BECAS_MAIL_CONTACTO` del `.env` (se lee en `config/becas.php` → `mails.contacto`, con `becas@tresarroyos.gov.ar` por defecto). Lo usan `ContactoController` (a quién le llega la consulta), la sección de contacto de la home y el aviso del registro. Para cambiarlo, solo el `.env` (en `phpunit.xml` está fijo para que los tests no dependan del `.env`).

El **teléfono, el WhatsApp y el horario de atención** de la sección de contacto salen igual del `.env` (`BECAS_TELEFONO`, `BECAS_WHATSAPP`, `BECAS_HORARIO` → `config/becas.php`, `datos_de_contacto`) y se muestran en `resources/views/components/contact-form.blade.php`. Si uno queda vacío, esa línea no se muestra. Para agregar otro dato: variable en `.env.example` y `phpunit.xml`, clave en `config/becas.php` y una línea más en la vista. Test: `tests/Feature/ContactTest.php`.

## Reglas que conviene respetar

- **Nada se borra en cascada**: las claves foráneas son `restrict`. Personas, inscripciones y documentos se borran de forma lógica (`softDeletes`).
- **El estado vive en `inscription_scholarships`**, no en la inscripción.
- **Los documentos no se hardcodean**: se piden según `document_requirements`.
- **Nunca nombres de rol o estado como texto suelto**: usar siempre el enum (`UserRole::Admin`, `ScholarshipStatus::Aprobada`).
- Los archivos subidos son sensibles (DNI, recibos): disco privado y ruta con permisos, nunca públicos.
- Antes de operar sobre una inscripción, verificar que pertenece al usuario (Policy).
- Sin datos personales en logs.
