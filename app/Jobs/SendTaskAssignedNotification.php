<?php

namespace App\Jobs;

use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssignedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Queued Job: SendTaskAssignedNotification
 *
 * This job is dispatched to the queue (not processed synchronously)
 * so the API response returns immediately without waiting for the
 * email to be sent. This is crucial for good API performance.
 *
 * Flow:
 * 1. TaskController calls TaskAssignmentService::assignTask()
 * 2. Service dispatches this job to the queue
 * 3. Queue worker picks up the job and sends the email
 * 4. User receives the email notification
 */
class SendTaskAssignedNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Number of times to retry if the job fails (e.g., email server down).
     */
    public int $tries = 3;

    /**
     * Wait 60 seconds between retries.
     */
    public int $backoff = 60;

    public function __construct(
        public Task $task,
        public User $assignee
    ) {}

    public function handle(): void
    {
        $this->assignee->notify(new TaskAssignedNotification($this->task));
    }
}
