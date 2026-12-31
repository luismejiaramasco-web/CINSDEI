<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('appointments:check')->everyMinute();

// Recordatorio diario PWA de fechas límite de pago (7 días antes, 3 días antes y HOY) a las 9:00 AM CDMX
Schedule::command('payments:check-reminders --milestones=7,3,0')
    ->dailyAt('09:00')
    ->timezone('America/Mexico_City')
    ->withoutOverlapping();

// Segundo aviso a las 3:00 PM CDMX únicamente si hay pagos que vencen HOY
Schedule::command('payments:check-reminders --today-only')
    ->dailyAt('15:00')
    ->timezone('America/Mexico_City')
    ->withoutOverlapping();

// Descarga mensual automática SAT (CSF + Opinión 32-D) a las 3:00 AM días 1 al 3 de cada mes
// (días 2 y 3 reintentan automáticamente solo los afiliados que fallaron o faltaron)
Schedule::command('sat:download-monthly')
    ->cron('0 3 1-3 * *')
    ->timezone('America/Mexico_City')
    ->withoutOverlapping(180);
