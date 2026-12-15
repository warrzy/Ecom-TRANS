<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Accès support ECOM TOUCH : clôture des accès arrivés à échéance (refusés dès l'échéance).
Schedule::command('access:expire-support')->hourly()->withoutOverlapping();
