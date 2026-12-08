<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Respaldo diario de la base de datos (requiere `php artisan schedule:work` o una tarea programada del sistema).
Schedule::command('cafesync:respaldar')->dailyAt('23:30')->withoutOverlapping();

// Depura la bitácora de seguridad de más de 180 días (EventoSeguridad::prunable).
Schedule::command('model:prune')->daily();
