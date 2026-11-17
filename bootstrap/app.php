<?php

use App\Http\Middleware\EnsureUserIsEnabled;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'enabled' => EnsureUserIsEnabled::class,
        ]);

        // Sanctum en modo SPA: los pedidos a /api que salen de nuestras propias pantallas usan la
        // sesión y el token CSRF de siempre (sin tokens de API).
        $middleware->statefulApi();

        $middleware->web(append: [
            EnsureUserIsEnabled::class,
        ]);

        // Cabeceras de seguridad en todas las respuestas (también las de la API y las descargas).
        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
