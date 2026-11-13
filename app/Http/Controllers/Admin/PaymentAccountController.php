<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DocumentSubject;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoadAccountRequest;
use App\Http\Requests\Admin\RejectAccountRequest;
use App\Models\Inscription;
use App\Models\PaymentAccount;
use App\Services\CuentaDeCobroService;
use App\Services\RevisionCuentasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * La cuenta de cobro de una inscripción en el panel de administración:
 *  - Revisión (`show`, `verify`, `reject`): muestra el CBU completo junto a la imagen y permite verificarla o
 *    rechazarla con un motivo. La ruta exige el permiso `ver_cuentas`; acá se controla además, con la policy, que la
 *    inscripción esté enviada y tenga cuenta, y que la cuenta que se revisa siga siendo la vigente (el alumno pudo
 *    cargar otra mientras tanto).
 *  - Carga en nombre del alumno (`create`, `store`): para quien no puede hacerlo solo. La ruta exige el permiso
 *    `cargar_cuentas`; la policy `cargarCuentaDelAlumno` controla el resto. Queda en el historial quién la cargó.
 */
class PaymentAccountController extends Controller
{
    public function show(Request $request, Inscription $inscription, RevisionCuentasService $revision): Response
    {
        Gate::authorize('verCuenta', $inscription);

        $cuenta = $revision->cuentaVigente($inscription);

        // Mirar el CBU entero queda anotado en el historial (quién y cuándo, nunca el número).
        $revision->registrarConsulta($inscription, $cuenta, $request->user());

        return response()
            ->view('admin.cuentas.show', [
                'inscripcion' => $inscription,
                'cuenta' => $cuenta,
                'cbu' => $revision->formatear($cuenta->cbu),
            ])
            ->header('Cache-Control', 'no-store, private');
    }

    public function create(Inscription $inscription, CuentaDeCobroService $cuentas): View
    {
        Gate::authorize('cargarCuentaDelAlumno', $inscription);

        return view('admin.cuentas.cargar', [
            'inscripcion' => $inscription,
            'titulares' => $cuentas->titulares($inscription),
            'cuentaActual' => $cuentas->resumenParaAdmin($inscription),
            'prefijoCbu' => config('becas.cuenta.prefijo_cbu'),
        ]);
    }

    public function store(LoadAccountRequest $request, Inscription $inscription, CuentaDeCobroService $cuentas): RedirectResponse
    {
        $cuentas->guardar(
            $inscription,
            $request->user(),
            DocumentSubject::from($request->validated('holder')),
            $request->validated('cbu'),
            $request->file('imagen'),
            $request->safe()->except(['holder', 'cbu', 'imagen']),
            cargadaPorLaAdministracion: true,
        );

        return $this->volver($inscription, 'Cuenta cargada. Queda sin verificar: se puede revisar cuando haga falta.');
    }

    public function verify(Request $request, Inscription $inscription, PaymentAccount $account, RevisionCuentasService $revision): RedirectResponse
    {
        if ($respuesta = $this->noEsLaVigente($inscription, $account)) {
            return $respuesta;
        }

        $revision->verificar($inscription, $account, $request->user());

        return $this->volver($inscription, 'Cuenta verificada.');
    }

    public function reject(RejectAccountRequest $request, Inscription $inscription, PaymentAccount $account, RevisionCuentasService $revision): RedirectResponse
    {
        if ($respuesta = $this->noEsLaVigente($inscription, $account)) {
            return $respuesta;
        }

        $revision->rechazar($inscription, $account, $request->user(), $request->validated('reason'));

        return $this->volver($inscription, 'Cuenta rechazada. El alumno va a ver el motivo en su panel.');
    }

    /**
     * Si el alumno cargó otra cuenta mientras se revisaba esta, no se toca nada y se vuelve al detalle.
     */
    private function noEsLaVigente(Inscription $inscripcion, PaymentAccount $cuenta): ?RedirectResponse
    {
        Gate::authorize('verCuenta', $inscripcion);

        if ($inscripcion->payment_account_id === $cuenta->id) {
            return null;
        }

        return redirect()
            ->to(route('admin.inscripciones.ver', $inscripcion).'#cuenta')
            ->withErrors(['cuenta' => 'El alumno cargó otra cuenta mientras la revisabas. Abrí la nueva para revisarla.']);
    }

    private function volver(Inscription $inscripcion, string $mensaje): RedirectResponse
    {
        return redirect()->to(route('admin.inscripciones.ver', $inscripcion).'#cuenta')->with('status', $mensaje);
    }
}
