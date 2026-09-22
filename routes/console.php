<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('view-events:prune')->daily();
Schedule::command('images:prune-trashed')->hourly();
// Keep the admin Cron log from growing forever.
Schedule::command('cron-logs:prune')->daily();
