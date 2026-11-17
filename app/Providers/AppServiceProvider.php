<?php

namespace App\Providers;

use App\Models\Call;
use App\Models\DocumentRequirement;
use App\Models\DocumentType;
use App\Models\Institution;
use App\Models\Person;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Nombres cortos para guardar en la auditoría (`audit_logs.subject_type`) en lugar del nombre completo de la clase.
        Relation::morphMap([
            'user' => User::class,
            'call' => Call::class,
            'institution' => Institution::class,
            'requirement' => DocumentRequirement::class,
            'document_type' => DocumentType::class,
            'person' => Person::class,
        ]);

        // Por IP. Las cuentas nuevas y los mails de contacto son lo que más se presta al abuso.
        RateLimiter::for('register', fn (Request $request) => Limit::perHour(10)->by($request->ip()));
        RateLimiter::for('contact', fn (Request $request) => Limit::perHour(5)->by($request->ip()));
        // Cada pedido manda un mail: sin tope, alguien podría usarlo para llenar de mails la casilla de otra persona.
        RateLimiter::for('password-reset', fn (Request $request) => [
            Limit::perHour(10)->by($request->ip()),
            Limit::perHour(3)->by(mb_strtolower((string) $request->input('email'))),
        ]);
    }
}
