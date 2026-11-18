<?php

namespace App\Enums;

/**
 * Qué hecho se registra en la auditoría (`audit_logs.event`). Los valores se guardan en español.
 *
 * Para registrar un hecho nuevo: agregar el `case` acá con su `label()`, llamar a `AuditoriaService::registrar(...)`
 * donde ocurre, y explicarlo en palabras en `AuditoriaService::describir()`. No hace falta migración.
 */
enum AuditEvent: string
{
    case UsuarioRegistrado = 'usuario_registrado';
    case RolCambiado = 'rol_cambiado';
    case PermisosCambiados = 'permisos_cambiados';
    case UsuarioDeshabilitado = 'usuario_deshabilitado';
    case UsuarioHabilitado = 'usuario_habilitado';
    case EnlaceDeClaveReenviado = 'enlace_de_clave_reenviado';
    case ConvocatoriaCreada = 'convocatoria_creada';
    case ConvocatoriaModificada = 'convocatoria_modificada';
    case InstitucionCreada = 'institucion_creada';
    case InstitucionModificada = 'institucion_modificada';
    case InstitucionUnificada = 'institucion_unificada';
    case InstitucionEliminada = 'institucion_eliminada';
    case RequisitoCreado = 'requisito_creado';
    case RequisitoModificado = 'requisito_modificado';
    case RequisitoEliminado = 'requisito_eliminado';
    case TipoDeDocumentoCreado = 'tipo_de_documento_creado';
    case TipoDeDocumentoModificado = 'tipo_de_documento_modificado';
    case TipoDeDocumentoEliminado = 'tipo_de_documento_eliminado';
    case CuentasExportadas = 'cuentas_exportadas';
    case InscripcionesExportadas = 'inscripciones_exportadas';
    case AprobadasSinCuentaExportadas = 'aprobadas_sin_cuenta_exportadas';
    case PersonaCorregida = 'persona_corregida';
    case DniCambiado = 'dni_cambiado';

    public function label(): string
    {
        return match ($this) {
            self::UsuarioRegistrado => 'Usuario registrado',
            self::RolCambiado => 'Rol cambiado',
            self::PermisosCambiados => 'Permisos cambiados',
            self::UsuarioDeshabilitado => 'Usuario deshabilitado',
            self::UsuarioHabilitado => 'Usuario habilitado',
            self::EnlaceDeClaveReenviado => 'Enlace de clave reenviado',
            self::ConvocatoriaCreada => 'Convocatoria creada',
            self::ConvocatoriaModificada => 'Convocatoria modificada',
            self::InstitucionCreada => 'Institución agregada',
            self::InstitucionModificada => 'Institución modificada',
            self::InstitucionUnificada => 'Instituciones unificadas',
            self::InstitucionEliminada => 'Institución eliminada',
            self::RequisitoCreado => 'Requisito agregado',
            self::RequisitoModificado => 'Requisito modificado',
            self::RequisitoEliminado => 'Requisito eliminado',
            self::TipoDeDocumentoCreado => 'Tipo de documento agregado',
            self::TipoDeDocumentoModificado => 'Tipo de documento modificado',
            self::TipoDeDocumentoEliminado => 'Tipo de documento eliminado',
            self::CuentasExportadas => 'Descarga de cuentas de cobro',
            self::InscripcionesExportadas => 'Descarga de inscripciones',
            self::AprobadasSinCuentaExportadas => 'Descarga de aprobadas sin cuenta',
            self::PersonaCorregida => 'Persona corregida',
            self::DniCambiado => 'DNI cambiado',
        };
    }
}
