<?php

use App\Services\AvisosPorMailService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('loteo:avisar-convocatoria', function (AvisosPorMailService $avisos) {
    $this->info('Avisos en cola: '.$avisos->convocatoriaPorFecha());
})->purpose('Avisa por mail si las inscripciones web abrieron o cerraron por la fecha');

/*
 * En el servidor alcanza con un solo cron (en tu máquina: php artisan schedule:work):
 *   * * * * * cd /ruta/del/sitio && php artisan schedule:run >> /dev/null 2>&1
 */
Schedule::command('loteo:avisar-convocatoria')->everyFiveMinutes()->withoutOverlapping(10);
// Manda los mails que están en cola.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping(5)->runInBackground();
