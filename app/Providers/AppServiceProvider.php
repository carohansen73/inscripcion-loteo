<?php

namespace App\Providers;

use App\Models\Convocatoria;
use App\Models\Documento;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Nombres cortos para guardar en la auditoría (`auditoria.sujeto_tipo`) en lugar del nombre completo de la clase.
        Relation::morphMap([
            'usuario' => User::class,
            'convocatoria' => Convocatoria::class,
            'persona' => Persona::class,
            'inscripcion' => Inscripcion::class,
            'documento' => Documento::class,
        ]);

        // Subir y quitar archivos: alcanza para un grupo familiar grande y frena a quien quiera llenar el disco.
        RateLimiter::for('documentos', fn (Request $request) => Limit::perMinute(100)->by($request->user()?->id ?: $request->ip()));
        // Cada consulta manda un mail a la oficina.
        RateLimiter::for('contact', fn (Request $request) => Limit::perHour(5)->by($request->ip()));
        // Por IP. Las cuentas nuevas son lo que más se presta al abuso.
        RateLimiter::for('register', fn (Request $request) => Limit::perHour(10)->by($request->ip()));
        // Cada pedido manda un mail: sin tope, alguien podría usarlo para llenar de mails la casilla de otra persona.
        RateLimiter::for('password-reset', fn (Request $request) => [
            Limit::perHour(10)->by($request->ip()),
            Limit::perHour(3)->by(mb_strtolower((string) $request->input('email'))),
        ]);
    }
}
