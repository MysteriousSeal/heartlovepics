<?php

namespace App\Support;

/**
 * public/storage is a symlink (storage:link) that lets the web server send
 * uploaded images without Laravel. During maintenance it is taken away, so
 * those requests reach Laravel and get the 503 too; it comes back after.
 * Only the link is removed, never the files, and a real directory in its
 * place is left alone. A state file remembers that maintenance removed it,
 * so nothing happens on normal requests.
 */
class PublicStorageLink
{
    public function __construct(
        private string $link,
        private string $target,
        private string $stateFile,
    ) {}

    public static function default(): self
    {
        return new self(public_path('storage'), storage_path('app/public'), storage_path('framework/maintenance-storage-unlinked'));
    }

    /** Match the link to the maintenance switch; true when they match afterwards. */
    public function sync(bool $down): bool
    {
        if ($down === $this->unlinkedForMaintenance()) {
            return true;
        }

        return $down ? $this->unlink() : $this->relink();
    }

    public function unlinkedForMaintenance(): bool
    {
        return is_file($this->stateFile);
    }

    public function isLinked(): bool
    {
        return is_link($this->link);
    }

    public function isRealDirectory(): bool
    {
        return ! is_link($this->link) && is_dir($this->link);
    }

    private function unlink(): bool
    {
        if (! is_link($this->link)) {
            return false;
        }

        // Mark first: if the request dies between the two steps, the next one relinks.
        if (@file_put_contents($this->stateFile, $this->target) === false) {
            return false;
        }

        if (! @unlink($this->link) && is_link($this->link)) {
            @unlink($this->stateFile);

            return false;
        }

        return true;
    }

    private function relink(): bool
    {
        if (! file_exists($this->link) && ! is_link($this->link) && ! @symlink($this->target, $this->link) && ! is_link($this->link)) {
            return false;
        }

        @unlink($this->stateFile);

        return true;
    }
}
