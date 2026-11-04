/**
 * Pantalla "Revisar y enviar": solo pide confirmación antes de enviar la inscripción.
 * El envío es un formulario común (POST /inscripcion/enviar), sin API.
 */
import { activarConfirmaciones } from '../lib/confirmar.js';

activarConfirmaciones();
