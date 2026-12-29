<?php

namespace App\Console\Commands;

use App\Support\PublicStorageLink;
use Illuminate\Console\Command;

/**
 * Applies MAINTENANCE_MODE to uploaded images right away (removes or restores
 * the public/storage link). The site also does this on its next request, but
 * only if the web server's user may change public/.
 */
class SyncMaintenanceStorage extends Command
{
    protected $signature = 'maintenance:sync';

    protected $description = 'Block or unblock uploaded images to match MAINTENANCE_MODE';

    public function handle(PublicStorageLink $link): int
    {
        $down = (bool) config('app.maintenance_mode');

        if ($link->isRealDirectory()) {
            $this->warn('public/storage is a real folder, not a link: images there are not blocked.');

            return self::FAILURE;
        }

        if (! $link->sync($down)) {
            $this->error('Could not '.($down ? 'remove' : 'restore').' the public/storage link. Check that this user may write to public/.');

            return self::FAILURE;
        }

        $this->info($down
            ? 'Maintenance is on: uploaded images are blocked.'
            : 'Maintenance is off: uploaded images are served normally.');

        return self::SUCCESS;
    }
}
