<?php

namespace App\Services;

use App\Jobs\SendTaskAssignedNotification;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class TaskAssignmentService
{
    /**
     * Create a task within a project and notify the assigned user.
     *
     * This service encapsulates the business logic for task assignment:
     * 1. Validates the assigned user exists
     * 2. Validates the due date is within project timeline
     * 3. Creates the task
     * 4. Dispatches a notification job to the queue
     *
     * @param Project $project The project to add the task to
     * @param array   $data    Validated task data from the request
     * @return Task   The created task
     *
     * @throws ValidationException If business rules are violated
     */
    public function assignTask(Project $project, array $data): Task
    {
        // Validate assigned user exists
        $assignee = User::find($data['assigned_to']);

        if (!$assignee) {
            throw ValidationException::withMessages([
                'assigned_to' => ['The assigned user does not exist.'],
            ]);
        }

        // Validate due date falls within project timeline
        $dueDate = \Carbon\Carbon::parse($data['due_date']);
        if ($dueDate->gt($project->end_date)) {
            throw ValidationException::withMessages([
                'due_date' => ['Task due date cannot exceed the project end date (' . $project->end_date->toDateString() . ').'],
            ]);
        }

        // Create the task
        $task = $project->tasks()->create($data);

        // Dispatch notification to queue (non-blocking)
        $this->notifyAssignee($task);

        return $task;
    }

    /**
     * Send a notification to the assigned user about a new/reassigned task.
     * Uses a queued job so it doesn't block the API response.
     */
    public function notifyAssignee(Task $task): void
    {
        $assignee = $task->assignee;

        if ($assignee) {
            SendTaskAssignedNotification::dispatch($task, $assignee);
        }
    }
}
