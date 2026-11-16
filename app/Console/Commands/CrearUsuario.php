<?php

namespace App\Console\Commands;

use App\Services\UsuariosConRolService;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Crea un administrador o un superadmin desde la consola: es la forma de crear el primer superadmin en el servidor
 * (no hay seeder de usuarios para producción) y de dar de alta a los administradores reales.
 *
 *   php artisan becas:crear-usuario persona@tresarroyos.gov.ar --rol=superadmin
 *
 * Si el email no existe, pide DNI, nombre, apellido y la clave (oculta, dos veces; nunca por argumento, para que no
 * quede en el historial de la consola). Si el email ya existe, solo le asigna el rol. La lógica está en
 * `UsuariosConRolService`; este comando solo pregunta y muestra el resultado.
 *
 * Dónde tocar: qué se pregunta y cómo, acá; qué se valida y qué roles se permiten, en `UsuariosConRolService`.
 */
class CrearUsuario extends Command
{
    protected $signature = 'becas:crear-usuario
        {email : Email con el que va a entrar}
        {--rol=admin : admin o superadmin}
        {--dni= : DNI (solo números); si no se pone, se pregunta}
        {--nombre= : Nombre; si no se pone, se pregunta}
        {--apellido= : Apellido; si no se pone, se pregunta}';

    protected $description = 'Crea un administrador o un superadmin (o le da ese rol a un usuario que ya existe)';

    private const INTENTOS_DE_CLAVE = 3;

    public function handle(UsuariosConRolService $usuarios): int
    {
        try {
            $rol = $usuarios->rolPermitido((string) $this->option('rol'));
            $usuarios->verificarQueExisteElRol($rol);
            $email = (string) $this->argument('email');

            if ($usuarios->existe($email)) {
                $datos = ['email' => $email];
                $this->components->info('Ese email ya tiene cuenta: solo se le va a asignar el rol, sin tocar su clave ni sus datos.');
            } else {
                $datos = $this->pedirDatosDelUsuarioNuevo($email);

                if ($datos === null) {
                    return self::FAILURE;
                }
            }

            $usuario = $usuarios->crearOAsignar($datos, $rol);
        } catch (ValidationException $e) {
            foreach ($e->validator->errors()->all() as $mensaje) {
                $this->components->error($mensaje);
            }

            return self::FAILURE;
        } catch (InvalidArgumentException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info($usuario->wasRecentlyCreated
            ? "Listo: se creó {$usuario->email} como {$rol->value}, con el email ya verificado."
            : "Listo: {$usuario->email} ahora es {$rol->value}.");

        if ($usuario->disabled_at !== null) {
            $this->components->warn('Ojo: esa cuenta está deshabilitada, así que todavía no puede entrar.');
        }

        return self::SUCCESS;
    }

    /**
     * @return array{email: string, dni: string, nombre: string, apellido: string, clave: string}|null null si no se pudo pedir la clave
     */
    private function pedirDatosDelUsuarioNuevo(string $email): ?array
    {
        $dni = preg_replace('/[\s.]/', '', (string) ($this->option('dni') ?: $this->ask('DNI (solo números)')));
        $nombre = (string) ($this->option('nombre') ?: $this->ask('Nombre'));
        $apellido = (string) ($this->option('apellido') ?: $this->ask('Apellido'));
        $clave = $this->pedirClave();

        if ($clave === null) {
            return null;
        }

        return compact('email', 'dni', 'nombre', 'apellido', 'clave');
    }

    /**
     * Pide la clave oculta dos veces, hasta que coincidan.
     */
    private function pedirClave(): ?string
    {
        for ($intento = 1; $intento <= self::INTENTOS_DE_CLAVE; $intento++) {
            $clave = (string) $this->secret('Clave (mínimo 12 caracteres, con mayúsculas, minúsculas y números)');

            if ($clave === (string) $this->secret('Repetí la clave')) {
                return $clave;
            }

            $this->components->warn('Las dos claves no coinciden.');
        }

        $this->components->error('No se pudo confirmar la clave. No se creó nada.');

        return null;
    }
}
