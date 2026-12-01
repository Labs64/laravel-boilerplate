<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Removes entries of the audit trail after ACTIVITYLOG_RETENTION_DAYS. Needs the scheduler: php artisan schedule:work (or a cron job running schedule:run).
Schedule::command('activitylog:clean --force')->daily();
