<?php

namespace App\Listeners;

use App\Services\CronLogService;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Console\Scheduling\Event;

class LogScheduledTask
{
    public function __construct(private CronLogService $cronLogs) {}

    public function handleStarting(ScheduledTaskStarting $event): void
    {
        if ($this->isQueueWorker($event->task)) {
            return;
        }

        $this->cronLogs->start($event->task);
    }

    public function handleFinished(ScheduledTaskFinished $event): void
    {
        if ($this->isQueueWorker($event->task)) {
            return;
        }

        $this->cronLogs->finish($event->task, $event->runtime);
    }

    public function handleFailed(ScheduledTaskFailed $event): void
    {
        if ($this->isQueueWorker($event->task)) {
            return;
        }

        $this->cronLogs->fail($event->task, $event->exception);
    }

    /** The every-minute queue worker would otherwise flood the cron log. */
    private function isQueueWorker(Event $task): bool
    {
        return str_contains((string) $task->command, 'queue:work');
    }
}
