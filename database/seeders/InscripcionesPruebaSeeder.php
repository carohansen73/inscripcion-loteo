<?php

namespace Database\Seeders;

use App\Enums\CanalInscripcion;
use App\Enums\EstadoInscripcion;
use App\Enums\UserRole;
use App\Models\Convocatoria;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class InscripcionesPruebaSeeder extends Seeder
{
    public function run(): void
    {
        $convocatoria = Convocatoria::vigente() ?? Convocatoria::query()->create([
            'nombre' => 'Convocatoria de prueba',
            'apertura' => now()->subDay(),
            'cierre' => now()->addDays(30),
            'cerrada_manualmente' => false,
        ]);

        $vecinoExistente = User::role(UserRole::Ciudadano->value)->first()
            ?? User::query()->firstOrCreate(
                ['email' => 'vecino1@prueba.local'],
                [
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );

        if (! $vecinoExistente->hasRole(UserRole::Ciudadano->value)) {
            $vecinoExistente->assignRole(UserRole::Ciudadano->value);
        }

        $nuevoVecino = User::query()->firstOrCreate(
            ['email' => 'vecino2@prueba.local'],
            [
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        if (! $nuevoVecino->hasRole(UserRole::Ciudadano->value)) {
            $nuevoVecino->assignRole(UserRole::Ciudadano->value);
        }

        $persona1 = $vecinoExistente->persona ?? Persona::query()->firstOrCreate(
            ['dni' => '34111222'],
            [
                'usuario_id' => $vecinoExistente->id,
                'cuil' => '20341112225',
                'nombre' => 'Lucía',
                'apellido' => 'Fernández',
                'fecha_nacimiento' => '1989-05-14',
                'nacionalidad' => 'Argentina',
                'estado_civil' => 'Soltera',
                'telefono' => '2983551122',
                'email' => $vecinoExistente->email,
                'localidad' => 'Tres Arroyos',
                'calle' => 'Av. Moreno',
                'numero' => '450',
            ]
        );

        $persona2 = $nuevoVecino->persona ?? Persona::query()->firstOrCreate(
            ['dni' => '36888999'],
            [
                'usuario_id' => $nuevoVecino->id,
                'cuil' => '20368889993',
                'nombre' => 'Martín',
                'apellido' => 'Gómez',
                'fecha_nacimiento' => '1992-11-03',
                'nacionalidad' => 'Argentina',
                'estado_civil' => 'Casado',
                'telefono' => '2983558899',
                'email' => $nuevoVecino->email,
                'localidad' => 'Tres Arroyos',
                'calle' => 'Colón',
                'numero' => '1120',
            ]
        );
        $persona2->forceFill(['usuario_id' => $nuevoVecino->id])->save();

        Inscripcion::query()->firstOrCreate(
            [
                'convocatoria_id' => $convocatoria->id,
                'solicitante_id' => $persona1->id,
            ],
            [
                'estado' => EstadoInscripcion::EnRevision,
                'canal' => CanalInscripcion::Web,
                'fecha_aceptacion_pliego' => now()->subHours(6),
                'fecha_envio' => now()->subHours(5),
            ]
        );

        Inscripcion::query()->firstOrCreate(
            [
                'convocatoria_id' => $convocatoria->id,
                'solicitante_id' => $persona2->id,
            ],
            [
                'estado' => EstadoInscripcion::Incompleta,
                'canal' => CanalInscripcion::Web,
                'fecha_aceptacion_pliego' => now()->subHours(3),
                'fecha_envio' => now()->subHours(2),
                'mensaje_oficina' => 'Falta adjuntar comprobante de ingresos actualizado.',
            ]
        );
    }
}
