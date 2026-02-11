<?php

namespace Tests\Unit;

use App\Models\Project;
use App\Models\User;
use App\Services\TaskAssignmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TaskAssignmentServiceTest extends TestCase
{
    use RefreshDatabase;

    private TaskAssignmentService $service;
    private Project $project;
    private User $assignee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new TaskAssignmentService();
        $admin = User::factory()->admin()->create();
        $this->project = Project::factory()->create([
            'created_by' => $admin->id,
            'end_date'   => now()->addMonths(3),
        ]);
        $this->assignee = User::factory()->create();
    }

    public function test_can_assign_task_successfully(): void
    {
        Queue::fake();

        $task = $this->service->assignTask($this->project, [
            'title'       => 'Test Task',
            'description' => 'Test description',
            'due_date'    => now()->addDays(7)->toDateString(),
            'assigned_to' => $this->assignee->id,
        ]);

        $this->assertDatabaseHas('tasks', [
            'id'          => $task->id,
            'title'       => 'Test Task',
            'project_id'  => $this->project->id,
            'assigned_to' => $this->assignee->id,
        ]);
    }

    public function test_fails_when_assigned_user_does_not_exist(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->assignTask($this->project, [
            'title'       => 'Test Task',
            'due_date'    => now()->addDays(7)->toDateString(),
            'assigned_to' => 99999, // Non-existent user
        ]);
    }

    public function test_fails_when_due_date_exceeds_project_end_date(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->assignTask($this->project, [
            'title'       => 'Test Task',
            'due_date'    => now()->addYears(2)->toDateString(), // Way past project end
            'assigned_to' => $this->assignee->id,
        ]);
    }

    public function test_dispatches_notification_job_on_assignment(): void
    {
        Queue::fake();

        $this->service->assignTask($this->project, [
            'title'       => 'Notification Test',
            'due_date'    => now()->addDays(7)->toDateString(),
            'assigned_to' => $this->assignee->id,
        ]);

        Queue::assertPushed(\App\Jobs\SendTaskAssignedNotification::class);
    }

    public function test_task_defaults_to_pending_status(): void
    {
        Queue::fake();

        $task = $this->service->assignTask($this->project, [
            'title'       => 'Status Test',
            'due_date'    => now()->addDays(7)->toDateString(),
            'assigned_to' => $this->assignee->id,
        ]);

        $this->assertEquals('pending', $task->status);
    }
}
