<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * TaskAssignedNotification
 *
 * Sends an email to a user when they are assigned a new task.
 * The notification itself is queued (implements ShouldQueue)
 * for additional resilience.
 */
class TaskAssignedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Task $task
    ) {}

    /**
     * Notification channels - using mail only.
     * Could be extended to include 'database', 'slack', etc.
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Build the email message.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New Task Assigned: ' . $this->task->title)
            ->greeting('Hello ' . $notifiable->name . '!')
            ->line('You have been assigned a new task.')
            ->line('**Task:** ' . $this->task->title)
            ->line('**Project:** ' . $this->task->project->title)
            ->line('**Due Date:** ' . $this->task->due_date->toDateString())
            ->line('**Status:** ' . $this->task->status)
            ->action('View Task', url('/api/tasks/' . $this->task->id))
            ->line('Thank you for using the Project Management System!');
    }

    /**
     * Array representation (for database channel if needed later).
     */
    public function toArray(object $notifiable): array
    {
        return [
            'task_id'    => $this->task->id,
            'task_title' => $this->task->title,
            'project_id' => $this->task->project_id,
            'message'    => 'You have been assigned the task: ' . $this->task->title,
        ];
    }
}
