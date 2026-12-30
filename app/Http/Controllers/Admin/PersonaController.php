<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PersonaRequest;
use App\Models\Auditoria;
use App\Models\Convocatoria;
use App\Models\Persona;
use App\Models\User;
use App\Notifications\CuentaCreada;
use App\Services\EliminacionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as ReglaDeClave;
use Illuminate\View\View;
use Throwable;

/** El ciudadano visto por sus datos personales, tenga o no cuenta web. */
class PersonaController extends Controller
{
    /** Perfil. Si tiene cuenta web, es el mismo de siempre (`admin.ciudadanos.show`). */
    public function show(Persona $persona): View|RedirectResponse
    {
        if ($persona->usuario_id !== null) {
            session()->reflash(); // para no perder el aviso de lo que se acaba de guardar

            return redirect()->route('admin.ciudadanos.show', $persona->usuario_id);
        }

        return view('admin.ciudadanos.show', [
            'ciudadano' => null,
            'persona' => $persona,
            'inscripciones' => $persona->inscripciones()->with('convocatoria')->latest('id')->get(),
            'convocatoriaVigente' => Convocatoria::vigente(),
        ]);
    }

    public function edit(Persona $persona): View
    {
        return view('admin.ciudadanos.editar', ['persona' => $persona]);
    }

    public function update(PersonaRequest $request, Persona $persona): RedirectResponse
    {
        DB::transaction(function () use ($request, $persona) {
            $persona->fill($request->validated());
            $campos = array_keys($persona->getDirty());
            $persona->save();

            if ($campos !== []) {
                // Solo qué campos cambiaron, no los datos.
                Auditoria::create([
                    'actor_id' => $request->user()->id, 'evento' => 'persona_editada',
                    'sujeto_tipo' => 'persona', 'sujeto_id' => $persona->id, 'datos' => ['campos' => $campos],
                ]);
            }
        });

        return redirect()->route('admin.personas.show', $persona)->with('status', 'Datos del ciudadano actualizados.');
    }

    /** Borrado definitivo de la persona, su cuenta web y sus inscripciones rechazadas. */
    public function destroy(Request $request, Persona $persona, EliminacionService $eliminacion): RedirectResponse
    {
        try {
            $eliminacion->ciudadano($persona, $persona->usuario, $request->user());
        } catch (DomainException $motivo) {
            return back()->with('error', $motivo->getMessage());
        }

        return redirect()->route('admin.ciudadanos.index')->with('status', 'Ciudadano eliminado.');
    }

    /**
     * Le crea la cuenta web. `enlace`: elige su clave desde un mail. `clave`: la oficina le da una clave inicial.
     * El email queda verificado porque lo confirma la oficina.
     */
    public function crearCuenta(Request $request, Persona $persona): RedirectResponse
    {
        if ($persona->usuario_id !== null) {
            return back()->with('error', 'Este ciudadano ya tiene cuenta web.');
        }

        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        $datos = $request->validate([
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'modo' => ['required', 'in:enlace,clave'],
            'password' => ['exclude_unless:modo,clave', 'required', 'string', ReglaDeClave::defaults()],
        ], ['email.unique' => 'Ya hay una cuenta con ese email.'], ['password' => 'clave inicial']);

        DB::transaction(function () use ($request, $datos, $persona) {
            $usuario = User::create(['email' => $datos['email'], 'password' => $datos['password'] ?? Str::random(40)]);
            $usuario->forceFill(['email_verified_at' => now()])->save();
            $usuario->assignRole(UserRole::Ciudadano);

            $persona->email ??= $datos['email'];
            $persona->usuario()->associate($usuario)->save();

            Auditoria::create([
                'actor_id' => $request->user()->id, 'evento' => 'cuenta_creada',
                'sujeto_tipo' => 'persona', 'sujeto_id' => $persona->id, 'datos' => ['usuario_id' => $usuario->id, 'modo' => $datos['modo']],
            ]);
        });

        $conClave = $datos['modo'] === 'clave';
        $usuario = $persona->usuario;

        try {
            $usuario->notify(new CuentaCreada($conClave ? null : Password::createToken($usuario)));
            $enviado = true;
        } catch (Throwable $error) {
            report($error);
            $enviado = false;
        }

        if ($conClave) {
            return back()->with('status', 'Cuenta creada. Ya puede ingresar con su email y la clave inicial.'
                .($enviado ? " Le mandamos la bienvenida a {$datos['email']}." : ' No se pudo mandar el mail de bienvenida.'));
        }

        return $enviado
            ? back()->with('status', "Cuenta creada. Le mandamos a {$datos['email']} el enlace para elegir su clave.")
            : back()->with('error', 'La cuenta se creó, pero no se pudo mandar el mail. Puede pedir el enlace desde «Olvidé mi clave».');
    }
}
