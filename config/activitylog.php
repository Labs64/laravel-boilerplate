<?php

/*
 * The audit trail (spatie/laravel-activitylog): who changed users, roles and
 * licences. Only what the application logs itself is recorded (App\Support\Audit),
 * never the model's own attributes, so that no password or secret gets in.
 */
return [
    // Entries older than this are removed every day (activitylog:clean, scheduled in routes/console.php).
    'clean_after_days' => (int) env('ACTIVITYLOG_RETENTION_DAYS', 365),
];
