<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $manager;
    private User $user;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->manager = User::factory()->manager()->create();
        $this->user = User::factory()->create();
        $this->project = Project::factory()->create(['created_by' => $this->admin->id]);
    }

    // ── List Tasks ─────────────────────────────────────────

    public function test_can_list_project_tasks(): void
    {
        Task::factory()->count(3)->create(['project_id' => $this->project->id]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/projects/{$this->project->id}/tasks");

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure(['success', 'message', 'data', 'meta'])
            ->assertJsonCount(3, 'data');
    }

    public function test_can_filter_tasks_by_status(): void
    {
        Task::factory()->create([
            'project_id' => $this->project->id,
            'status'     => 'pending',
        ]);
        Task::factory()->create([
            'project_id' => $this->project->id,
            'status'     => 'done',
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/projects/{$this->project->id}/tasks?status=pending");

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonCount(1, 'data');
    }

    // ── Create Task (Manager Only) ─────────────────────────

    public function test_manager_can_create_task(): void
    {
        Queue::fake();

        $response = $this->actingAs($this->manager)
            ->postJson("/api/projects/{$this->project->id}/tasks", [
                'title'       => 'New Task',
                'description' => 'Task description',
                'due_date'    => $this->project->end_date->toDateString(),
                'assigned_to' => $this->user->id,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Task created and assigned successfully.',
            ])
            ->assertJsonPath('data.title', 'New Task');

        $this->assertDatabaseHas('tasks', ['title' => 'New Task']);
    }

    public function test_regular_user_cannot_create_task(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson("/api/projects/{$this->project->id}/tasks", [
                'title'       => 'Unauthorized Task',
                'due_date'    => now()->addDays(7)->toDateString(),
                'assigned_to' => $this->user->id,
            ]);

        $response->assertStatus(403)
            ->assertJson(['success' => false]);
    }

    // ── Update Task ────────────────────────────────────────

    public function test_manager_can_update_task(): void
    {
        $task = Task::factory()->create([
            'project_id'  => $this->project->id,
            'assigned_to' => $this->user->id,
        ]);

        $response = $this->actingAs($this->manager)
            ->putJson("/api/tasks/{$task->id}", [
                'status' => 'in-progress',
            ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.status', 'in-progress');
    }

    public function test_assigned_user_can_update_own_task(): void
    {
        $task = Task::factory()->create([
            'project_id'  => $this->project->id,
            'assigned_to' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)
            ->putJson("/api/tasks/{$task->id}", [
                'status' => 'done',
            ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.status', 'done');
    }

    public function test_unassigned_user_cannot_update_task(): void
    {
        $otherUser = User::factory()->create();
        $task = Task::factory()->create([
            'project_id'  => $this->project->id,
            'assigned_to' => $this->user->id,
        ]);

        $response = $this->actingAs($otherUser)
            ->putJson("/api/tasks/{$task->id}", [
                'status' => 'done',
            ]);

        $response->assertStatus(403)
            ->assertJson(['success' => false]);
    }

    // ── Delete Task (Manager Only) ─────────────────────────

    public function test_manager_can_delete_task(): void
    {
        $task = Task::factory()->create(['project_id' => $this->project->id]);

        $response = $this->actingAs($this->manager)
            ->deleteJson("/api/tasks/{$task->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Task deleted successfully.',
            ]);

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    // ── 404 Not Found ──────────────────────────────────────

    public function test_returns_404_for_nonexistent_task(): void
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/tasks/99999');

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Task not found.',
            ]);
    }
}
