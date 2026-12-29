<?php

use App\Models\Image;
use App\Services\PostMedia;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('images:protect-private', function () {
    $count = 0;
    foreach (Image::withTrashed()->where('is_private', true)->lazyById() as $image) {
        PostMedia::changeVisibility($image);
        $count++;
    }
    $this->info("Checked {$count} private posts.");
})->purpose('Move existing private post files out of public storage');

Schedule::command('view-events:prune')->daily();
Schedule::command('images:prune-trashed')->hourly();
// Keep the admin Cron log from growing forever.
Schedule::command('cron-logs:prune')->daily();

// Background jobs (video conversion). A short-lived worker each minute, so no
// separate always-on process is needed; one at a time.
Schedule::command('queue:work --stop-when-empty --tries=1 --timeout=1800')
    ->everyMinute()
    ->withoutOverlapping(40)
    ->runInBackground();
