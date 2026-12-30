<?php

/*
 * Solo en tu máquina (APP_ENV=local, ver el final de web.php): /mails muestra la lista y /mails/{cual} cada diseño, con
 * datos inventados. No manda nada ni usa la base de datos. Los textos se tocan en resources/views/emails.
 */

use App\Enums\EstadoInscripcion;
use App\Mail\ContactInquiry;
use App\Models\Persona;
use App\Models\User;
use App\Notifications\CuentaCreada;
use App\Notifications\InscripcionActualizada;
use App\Notifications\InscripcionesWeb;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Route;

$mails = function (): array {
    $usuario = function (bool $nuevo = false): User {
        $usuario = (new User)->forceFill(['id' => 0, 'email' => 'ana@example.com']);
        $usuario->setRelation('persona', new Persona(['nombre' => 'Ana', 'apellido' => 'Paz']));
        $usuario->wasRecentlyCreated = $nuevo;

        return $usuario;
    };
    $inscripcion = fn (EstadoInscripcion $estado, ?string $mensaje = null, bool $cambio = true, bool $cuenta = true) => fn () => (new InscripcionActualizada($estado, $cambio, $mensaje, 'Ana', $cuenta))->toMail($usuario());

    return [
        'bienvenida' => ['Bienvenida al registrarse', fn () => (new VerifyEmail)->toMail($usuario(true))],
        'confirmar-email' => ['Confirmar email (si pide otro enlace)', fn () => (new VerifyEmail)->toMail($usuario())],
        'cuenta-con-enlace' => ['Cuenta creada por la oficina: elige su clave', fn () => (new CuentaCreada('ejemplo'))->toMail($usuario())],
        'cuenta-con-clave' => ['Cuenta creada por la oficina: con clave inicial', fn () => (new CuentaCreada)->toMail($usuario())],
        'recuperar-clave' => ['Recuperar clave', fn () => (new ResetPassword('ejemplo'))->toMail($usuario())],
        'observacion' => ['Inscripción: observación de la oficina', $inscripcion(EstadoInscripcion::EnRevision, 'Acercate a la oficina con el original de tu DNI.', cambio: false)],
        'en-curso' => ['Inscripción: en curso', $inscripcion(EstadoInscripcion::Borrador)],
        'en-revision' => ['Inscripción: en revisión', $inscripcion(EstadoInscripcion::EnRevision)],
        'incompleta' => ['Inscripción: incompleta', $inscripcion(EstadoInscripcion::Incompleta, "Falta el dorso del DNI.\nEl recibo de sueldo no se lee bien.")],
        'aceptada' => ['Inscripción: aceptada', $inscripcion(EstadoInscripcion::Aceptada)],
        'rechazada' => ['Inscripción: rechazada', $inscripcion(EstadoInscripcion::Rechazada, 'El ingreso declarado no alcanza el mínimo del pliego.')],
        'sin-cuenta' => ['Inscripción: a quien no tiene cuenta web', $inscripcion(EstadoInscripcion::Incompleta, 'Falta el dorso del DNI.', cuenta: false)],
        'inscripciones-abiertas' => ['Abrieron las inscripciones web', fn () => (new InscripcionesWeb(true, now()->addMonth()->format('d/m/Y \a \l\a\s H:i')))->toMail($usuario())],
        'inscripciones-cerradas' => ['Cerraron las inscripciones web', fn () => (new InscripcionesWeb(false))->toMail($usuario())],
        'contacto' => ['Consulta desde la página (le llega a la oficina)', fn () => new ContactInquiry('Ana Paz', 'ana@example.com', '2983 000000', "Hola, quería saber\nqué documentos tengo que llevar.")],
    ];
};

Route::get('/mails', function () use ($mails) {
    $lista = collect($mails())->map(fn ($mail, $cual) => '<li><a href="'.e(url("/mails/{$cual}")).'">'.e($mail[0]).'</a></li>')->implode('');

    return '<!DOCTYPE html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Mails</title>'
        .'<body style="font:16px/2 system-ui;max-width:40rem;margin:2rem auto;padding:0 1rem"><h1>Diseños de los mails</h1><ul>'.$lista.'</ul></body></html>';
});

Route::get('/mails/{cual}', function (string $cual) use ($mails) {
    $mail = $mails()[$cual] ?? abort(404);

    return response((string) $mail[1]()->render());
});
