{{--
    Ayuda: el manual breve para quienes administran las becas, dentro del panel. La ve cualquiera que entre al panel,
    pero cada sección aparece solo si la persona tiene el permiso de esa pantalla (@can): así nadie lee de cosas que no
    puede hacer.

    Dónde tocar: el texto, acá. Si cambia una pantalla del panel, actualizar su sección. Para una sección nueva, copiar
    un bloque <section> y envolverlo en el @can del permiso que corresponda (App\Enums\UserPermission); sumarla también
    al índice de arriba.
--}}
@use('App\Enums\UserPermission')

@php
    $contacto = config('becas.mails.contacto');
    $h2 = 'text-lg font-semibold text-slate-800';
    $p = 'mt-2 text-sm leading-relaxed text-slate-700';
    $ul = 'mt-2 list-disc space-y-1 pl-5 text-sm leading-relaxed text-slate-700';
    $caja = 'mb-6 scroll-mt-24 rounded-2xl bg-white p-6 shadow-sm';
@endphp

<x-admin-layout titulo="Ayuda">
    <div class="mx-auto max-w-4xl">
        <p class="mb-6 rounded-xl bg-indigo-50 px-4 py-3 text-sm text-indigo-800" role="note">
            Acá se explica, paso a paso, lo que podés hacer en el panel. <strong>Ves solo lo que corresponde a tus permisos</strong>:
            si algo que necesitás no aparece, pedile el permiso a Sistemas.
        </p>

        {{-- Índice --}}
        <nav class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-label="Índice de la ayuda">
            <h2 class="{{ $h2 }}">En esta página</h2>
            <ul class="{{ $ul }}">
                <li><a href="#entrar" class="text-brand-strong underline">Entrar y cuidar tu cuenta</a></li>
                @can(UserPermission::VerInscripciones->value)
                    <li><a href="#revisar" class="text-brand-strong underline">Revisar una inscripción</a></li>
                    <li><a href="#informes" class="text-brand-strong underline">Informes y descargas</a></li>
                @endcan
                @canany([UserPermission::VerCuentas->value, UserPermission::CargarCuentas->value, UserPermission::ExportarCuentas->value])
                    <li><a href="#cuentas" class="text-brand-strong underline">Cuenta de cobro</a></li>
                @endcanany
                @canany([UserPermission::GestionarInstituciones->value, UserPermission::GestionarConvocatorias->value, UserPermission::GestionarRequisitos->value])
                    <li><a href="#configuracion" class="text-brand-strong underline">Configuración</a></li>
                @endcanany
                @can(UserPermission::GestionarPersonas->value)
                    <li><a href="#reclamo" class="text-brand-strong underline">Atender un reclamo: "no puedo registrarme"</a></li>
                @endcan
                @canany([UserPermission::GestionarUsuarios->value, UserPermission::VerAuditoria->value])
                    <li><a href="#sistema" class="text-brand-strong underline">Usuarios y auditoría</a></li>
                @endcanany
                <li><a href="#dudas" class="text-brand-strong underline">Dudas frecuentes</a></li>
            </ul>
        </nav>

        {{-- Entrar --}}
        <section id="entrar" class="{{ $caja }}" aria-labelledby="t-entrar">
            <h2 id="t-entrar" class="{{ $h2 }}">Entrar y cuidar tu cuenta</h2>
            <ol class="mt-2 list-decimal space-y-1 pl-5 text-sm leading-relaxed text-slate-700">
                <li>Te llega un mail de «{{ config('becas.mails.nombre') }}» con el botón <strong>Elegir mi clave</strong>. El enlace dura <strong>60 minutos</strong>.</li>
                <li>Elegí tu clave (mínimo 8 caracteres) y entrá con tu email y esa clave.</li>
                <li>Al entrar vas directo al panel de administración: las cuentas de administración no se inscriben a las becas, así que no usan la vista del alumno.</li>
            </ol>
            <p class="{{ $p }}">
                <strong>Si el enlace se venció o el mail no te llegó:</strong> pedile a Sistemas que te lo reenvíe, o en la pantalla de
                ingreso tocá <em>¿Olvidaste tu contraseña?</em> y poné tu email. Para cambiar tu email o tu clave, entrá a <strong>Mi perfil</strong> (abajo del menú).
            </p>
            <p class="{{ $p }}">
                <strong>Cuidá tu cuenta:</strong> no compartas tu clave, cerrá la sesión (<em>Cerrar sesión</em>, arriba a la derecha) si usás una
                compu compartida y no dejes abiertos listados con datos de alumnos.
            </p>
        </section>

        @can(UserPermission::VerInscripciones->value)
            {{-- Revisar --}}
            <section id="revisar" class="{{ $caja }}" aria-labelledby="t-revisar">
                <h2 id="t-revisar" class="{{ $h2 }}">Revisar una inscripción</h2>
                <p class="{{ $p }}">
                    Menú <strong>Inscripciones → Estudio</strong> o <strong>Transporte</strong>. Se ven las inscripciones <strong>ya enviadas</strong>
                    (los borradores no). Podés buscar por DNI, CUIL, nombre o número, y filtrar por estado e institución. Tocá una para ver el
                    <strong>detalle</strong>: datos del alumno, de su familia, lo que declaró, los documentos y el estado de cada beca.
                </p>

                @can(UserPermission::RevisarDocumentos->value)
                    <h3 class="mt-4 text-sm font-semibold text-slate-800">Documentos</h3>
                    <p class="{{ $p }}">En el detalle, cada documento se puede abrir (en una pestaña nueva) y:</p>
                    <ul class="{{ $ul }}">
                        <li><strong>Aprobar</strong>: el documento está bien.</li>
                        <li><strong>Rechazar</strong>: escribí el <strong>motivo</strong>, que lo lee el alumno (por ejemplo, «la foto del DNI no se lee»).</li>
                    </ul>
                @endcan

                @can(UserPermission::DecidirBecas->value)
                    <h3 class="mt-4 text-sm font-semibold text-slate-800">Decidir una beca</h3>
                    <p class="{{ $p }}">Cada beca pedida (Estudio, Transporte) se decide por separado, abajo en el detalle:</p>
                    <div class="mt-2 overflow-x-auto">
                        <table class="min-w-full text-left text-sm text-slate-700">
                            <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th scope="col" class="py-2 pr-4 font-medium">Decisión</th>
                                    <th scope="col" class="py-2 pr-4 font-medium">Qué pasa</th>
                                    <th scope="col" class="py-2 font-medium">¿Observación?</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr>
                                    <td class="py-2 pr-4 font-medium">Aprobar</td>
                                    <td class="py-2 pr-4">La beca queda aprobada y el alumno puede cargar su cuenta de cobro.</td>
                                    <td class="py-2">Opcional</td>
                                </tr>
                                <tr>
                                    <td class="py-2 pr-4 font-medium">Pedir correcciones</td>
                                    <td class="py-2 pr-4">Queda <em>Incompleta</em>: el alumno la corrige y la vuelve a enviar.</td>
                                    <td class="py-2"><strong>Obligatoria</strong> (qué corregir)</td>
                                </tr>
                                <tr>
                                    <td class="py-2 pr-4 font-medium">Rechazar</td>
                                    <td class="py-2 pr-4">Queda rechazada.</td>
                                    <td class="py-2"><strong>Obligatoria</strong> (por qué)</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <ul class="{{ $ul }}">
                        <li>La <strong>observación</strong> la lee el alumno (en su panel y por mail).</li>
                        <li>La <strong>nota interna</strong> es solo para la oficina: el alumno no la ve.</li>
                        <li>Al alumno le llega un mail con cada decisión.</li>
                    </ul>
                @endcan
            </section>

            {{-- Informes --}}
            <section id="informes" class="{{ $caja }}" aria-labelledby="t-informes">
                <h2 id="t-informes" class="{{ $h2 }}">Informes y descargas</h2>
                <ul class="{{ $ul }}">
                    <li><strong>No inscriptos</strong>: quiénes se registraron en el sitio pero todavía no se inscribieron.</li>
                    <li><strong>Aprobadas sin cuenta</strong>: las becas aprobadas cuyo alumno todavía no cargó la cuenta de cobro. Se puede descargar en Excel para avisarles.</li>
                    <li><strong>Exportar inscripciones</strong>: Excel con todas las inscripciones enviadas de la convocatoria. Filtrás por beca, estado y si tienen cuenta o no, y descargás. También podés bajar el Excel de una sola beca con el botón <strong>Descargar Excel</strong> de cada listado (Estudio o Transporte), con el estado que tengas elegido arriba (el de Estudio trae solo lo de Estudio y el de Transporte solo lo de Transporte, con el valor del pasaje); el buscador y los demás filtros del listado no se aplican al archivo.</li>
                    @can(UserPermission::VerBorradores->value)
                        <li><strong>Borradores</strong>: quiénes empezaron una inscripción y no la enviaron.</li>
                    @endcan
                </ul>
                <p class="{{ $p }}">
                    Los archivos descargados tienen <strong>datos personales</strong>: guardalos solo donde corresponda y no los reenvíes por mails o
                    chats personales. Cada descarga queda registrada.
                </p>
            </section>
        @endcan

        @canany([UserPermission::VerCuentas->value, UserPermission::CargarCuentas->value, UserPermission::ExportarCuentas->value])
            <section id="cuentas" class="{{ $caja }}" aria-labelledby="t-cuentas">
                <h2 id="t-cuentas" class="{{ $h2 }}">Cuenta de cobro</h2>
                <ul class="{{ $ul }}">
                    @can(UserPermission::VerCuentas->value)
                        <li><strong>Ver y revisar la cuenta</strong> (CBU completo e imagen) en el detalle de una inscripción aprobada: <em>Verificar</em> si coincide o <em>Rechazar</em> con un motivo (el alumno tiene que cargarla de nuevo).</li>
                    @endcan
                    @can(UserPermission::CargarCuentas->value)
                        <li><strong>Cargar la cuenta por el alumno</strong>, para quien no puede hacerlo solo. Si el titular es la madre o el padre y no estaba cargado, se piden sus datos (DNI, CUIL, nombre, apellido y fecha de nacimiento). Queda registrado que la cargaste vos.</li>
                    @endcan
                    @can(UserPermission::ExportarCuentas->value)
                        <li><strong>Exportar cuentas</strong>: archivo CSV con todos los CBU, para el sistema de subsidios. Es lo más delicado que hay: usalo solo para eso.</li>
                    @endcan
                </ul>
            </section>
        @endcanany

        @canany([UserPermission::GestionarInstituciones->value, UserPermission::GestionarConvocatorias->value, UserPermission::GestionarRequisitos->value])
            <section id="configuracion" class="{{ $caja }}" aria-labelledby="t-configuracion">
                <h2 id="t-configuracion" class="{{ $h2 }}">Configuración</h2>

                @can(UserPermission::GestionarInstituciones->value)
                    <h3 class="mt-4 text-sm font-semibold text-slate-800">Instituciones</h3>
                    <p class="{{ $p }}">
                        Es el listado que ven los alumnos en el paso <strong>Estudios</strong>. Si un alumno elige «Otra» y escribe una,
                        <strong>se agrega sola</strong>: pasá de vez en cuando a revisarlas.
                    </p>
                    <ul class="{{ $ul }}">
                        <li><strong>Agregar / editar</strong> una institución.</li>
                        <li><strong>Desactivar</strong>: deja de ofrecerse a los alumnos nuevos; las inscripciones que ya la eligieron la conservan.</li>
                        <li><strong>Unificar</strong>: si hay dos repetidas (por ejemplo «UNS» y «Universidad Nacional del Sur»), unificalas: las inscripciones de una pasan a la otra.</li>
                        <li><strong>Eliminar</strong>: solo si nadie la tiene elegida.</li>
                    </ul>
                @endcan

                @can(UserPermission::GestionarConvocatorias->value)
                    <h3 class="mt-4 text-sm font-semibold text-slate-800">Convocatorias</h3>
                    <p class="{{ $p }}">
                        Crear la convocatoria del año y cambiar las <strong>fechas de inscripción</strong> y de seguimiento. Dos convocatorias no pueden
                        tener fechas que se pisen: los alumnos ven una sola a la vez. Cambiar el cierre tiene efecto inmediato.
                    </p>
                @endcan

                @can(UserPermission::GestionarRequisitos->value)
                    <h3 class="mt-4 text-sm font-semibold text-slate-800">Requisitos de documentos</h3>
                    <p class="{{ $p }}">
                        Cambiar <strong>qué documentos se piden</strong> a cada beca, a quién (alumno, madre, padre, hijos) y en qué paso, y agregar
                        tipos de documento nuevos. Tené cuidado: cambiar un requisito afecta a las inscripciones nuevas.
                    </p>
                @endcan
            </section>
        @endcanany

        @can(UserPermission::GestionarPersonas->value)
            <section id="reclamo" class="{{ $caja }}" aria-labelledby="t-reclamo">
                <h2 id="t-reclamo" class="{{ $h2 }}">Atender un reclamo: «no puedo registrarme»</h2>
                <p class="{{ $p }}">
                    <strong>Caso típico:</strong> una persona llama porque, al registrarse, el sitio le dice <em>«No pudimos validar tus datos»</em>. Pasa cuando su
                    DNI <strong>ya estaba cargado</strong> (por ejemplo, un hijo la cargó como madre) con una <strong>fecha de nacimiento distinta</strong> de la que ella escribe.
                </p>
                <ol class="mt-2 list-decimal space-y-1 pl-5 text-sm leading-relaxed text-slate-700">
                    <li>Menú <strong>Sistema → Personas</strong>. Buscá por su <strong>DNI</strong>.</li>
                    <li>Entrá a la persona: ves qué <strong>fecha de nacimiento</strong> figura y en qué inscripciones aparece.</li>
                    <li>Confirmá con quien llama que su fecha es la correcta. Si la que figura estaba mal (error de tipeo del alumno), corregila y <strong>Guardar</strong>. Queda registrado.</li>
                    <li>Pedile que se registre de nuevo.</li>
                </ol>
                <p class="{{ $p }}">Solo se corrige a quien <strong>no tiene cuenta</strong>. Si ya tiene cuenta, sus datos son suyos (los cambia ella en <em>Tus datos</em>).</p>
            </section>
        @endcan

        @canany([UserPermission::GestionarUsuarios->value, UserPermission::VerAuditoria->value])
            <section id="sistema" class="{{ $caja }}" aria-labelledby="t-sistema">
                <h2 id="t-sistema" class="{{ $h2 }}">Usuarios y auditoría</h2>

                @can(UserPermission::GestionarUsuarios->value)
                    <h3 class="mt-4 text-sm font-semibold text-slate-800">Usuarios</h3>
                    <ul class="{{ $ul }}">
                        <li><strong>Registrar administrador</strong>: nombre, apellido, DNI y email. Le llega el mail para elegir su clave. Si no lo recibe o se vence, <strong>Reenviar enlace</strong> en su fila (solo aparece mientras no haya entrado).</li>
                        <li><strong>Cambiar el rol</strong> de alguien que ya tiene cuenta (por ejemplo, un alumno a administrador). Si no tiene nombre cargado, se piden en la misma fila. Una persona con inscripciones <strong>no puede ser administrador</strong> (podría aprobarse a sí misma): necesita una cuenta aparte.</li>
                        <li><strong>Permisos</strong>: a un administrador se le pueden dar permisos extra (ver cuentas, convocatorias, requisitos, auditoría, personas...) con el botón <strong>Permisos</strong> de su fila.</li>
                        <li><strong>Deshabilitar</strong> una cuenta: no puede volver a entrar. Siempre tiene que quedar al menos un superadmin habilitado, y nadie puede cambiar su propia cuenta.</li>
                    </ul>
                @endcan

                @can(UserPermission::VerAuditoria->value)
                    <h3 class="mt-4 text-sm font-semibold text-slate-800">Auditoría</h3>
                    <p class="{{ $p }}">
                        Registro de quién hizo cada cambio importante (usuarios, roles, permisos, fechas, descargas, correcciones de personas). Sirve para
                        controlar; no se puede modificar.
                    </p>
                @endcan
            </section>
        @endcanany

        {{-- Dudas --}}
        <section id="dudas" class="{{ $caja }}" aria-labelledby="t-dudas">
            <h2 id="t-dudas" class="{{ $h2 }}">Dudas frecuentes</h2>
            <ul class="{{ $ul }}">
                <li><strong>El alumno dice que no le llegan los mails:</strong> que revise la carpeta de spam. Los mails salen de la cuenta de Becas.</li>
                <li><strong>Un alumno quiere cambiar algo ya enviado:</strong> mientras la inscripción está <em>en revisión</em> no puede. Si hace falta, pedile correcciones y la vuelve a abrir.</li>
                <li><strong>Un alumno cargó mal su DNI:</strong> el DNI no se puede cambiar desde el sitio. Consultá con Sistemas.</li>
                <li><strong>Otra duda o un error en el panel:</strong> escribí a <a href="mailto:{{ $contacto }}" class="text-brand-strong underline">{{ $contacto }}</a>.</li>
            </ul>
        </section>
    </div>
</x-admin-layout>
