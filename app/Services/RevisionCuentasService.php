<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\InscriptionEventType;
use App\Models\Inscription;
use App\Models\InscriptionEvent;
use App\Models\PaymentAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * La revisión de la cuenta de cobro por parte de la administración. Quien tiene el permiso `ver_cuentas` ve el
 * CBU COMPLETO junto a la imagen que subió el alumno, los compara, y la verifica o la rechaza con un motivo
 * (el alumno lo lee y vuelve a cargarla). Es a pedido, cuando hay un reclamo o falla un pago: NO es un paso obligatorio,
 * las cuentas sin verificar también pasan al sistema de subsidios.
 *
 * Es el único lugar que muestra el CBU entero. Cada vez que se consulta queda un evento en el historial
 * (quién y cuándo), y el número NUNCA se escribe en el historial. Se puede cambiar de opinión: una cuenta
 * verificada se puede rechazar y al revés. Si el alumno carga otra cuenta, la nueva vuelve a estar pendiente.
 *
 * Dónde tocar: cómo se muestra el CBU, en `formatear()`; el texto del historial, en `registrar()`; quién puede, en
 * `InscriptionPolicy::verCuenta`.
 */
class RevisionCuentasService
{
    /**
     * La cuenta vigente de la inscripción (con su titular e imagen), o null si todavía no cargó ninguna.
     */
    public function cuentaVigente(Inscription $inscripcion): ?PaymentAccount
    {
        return $inscripcion->paymentAccount()->with(['person', 'document', 'reviewedBy'])->first();
    }

    /**
     * El CBU listo para comparar a ojo con la imagen: en dos bloques, como lo muestran los bancos
     * (8 y 14 dígitos). Ej.: "01400001 23456789012345".
     */
    public function formatear(string $cbu): string
    {
        return substr($cbu, 0, 8).' '.substr($cbu, 8);
    }

    /**
     * Deja anotado que `$revisor` miró la cuenta (se llama al abrir la pantalla que muestra el CBU entero).
     */
    public function registrarConsulta(Inscription $inscripcion, PaymentAccount $cuenta, User $revisor): void
    {
        $this->registrar($inscripcion, $revisor, InscriptionEventType::CuentaConsultada, $cuenta, null, null);
    }

    public function verificar(Inscription $inscripcion, PaymentAccount $cuenta, User $revisor): void
    {
        $this->revisar($inscripcion, $cuenta, $revisor, AccountStatus::Verificada, null);
    }

    public function rechazar(Inscription $inscripcion, PaymentAccount $cuenta, User $revisor, string $motivo): void
    {
        $this->revisar($inscripcion, $cuenta, $revisor, AccountStatus::Rechazada, trim($motivo));
    }

    private function revisar(Inscription $inscripcion, PaymentAccount $cuenta, User $revisor, AccountStatus $estado, ?string $motivo): void
    {
        DB::transaction(function () use ($inscripcion, $cuenta, $revisor, $estado, $motivo) {
            $anterior = $cuenta->status;

            $cuenta->forceFill([
                'status' => $estado,
                'reviewed_by' => $revisor->id,
                'reviewed_at' => now(),
                'rejection_reason' => $motivo,
            ])->save();

            $tipo = $estado === AccountStatus::Verificada ? InscriptionEventType::CuentaVerificada : InscriptionEventType::CuentaRechazada;

            $this->registrar($inscripcion, $revisor, $tipo, $cuenta, $anterior, $motivo);
        });
    }

    /**
     * Escribe el evento. El mensaje dice de quién es la cuenta (y el motivo si se rechaza), nunca el CBU. No lo ve
     * el alumno: de un rechazo lee el motivo de la cuenta, no quién la revisó.
     */
    private function registrar(Inscription $inscripcion, User $revisor, InscriptionEventType $tipo, PaymentAccount $cuenta, ?AccountStatus $anterior, ?string $motivo): void
    {
        $detalle = 'Titular: '.($cuenta->person->full_name ?: 'sin nombre cargado').'. Terminada en '.substr($cuenta->cbu, -4).'.';

        InscriptionEvent::create([
            'inscription_id' => $inscripcion->id,
            'type' => $tipo,
            'from_value' => $anterior?->value,
            'to_value' => $anterior === null ? null : $cuenta->status->value,
            'message' => $motivo === null ? $detalle : "{$detalle} Motivo: {$motivo}",
            'visible_to_applicant' => false,
            'actor_id' => $revisor->id,
        ]);
    }
}
