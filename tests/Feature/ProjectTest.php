<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    // ── List Projects ──────────────────────────────────────

    public function test_authenticated_user_can_list_projects(): void
    {
        $user = User::factory()->create();
        Project::factory()->count(3)->create();

        $response = $this->actingAs($user)
            ->getJson('/api/projects');

        $response->assertStatus(200)
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_unauthenticated_user_cannot_list_projects(): void
    {
        $response = $this->getJson('/api/projects');

        $response->assertStatus(401);
    }

    // ── Show Project ───────────────────────────────────────

    public function test_can_view_single_project(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $response = $this->actingAs($user)
            ->getJson("/api/projects/{$project->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $project->id);
    }

    // ── Create Project (Admin Only) ────────────────────────

    public function test_admin_can_create_project(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)
            ->postJson('/api/projects', [
                'title'       => 'New Project',
                'description' => 'Project description',
                'start_date'  => '2024-01-01',
                'end_date'    => '2024-06-30',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'New Project');

        $this->assertDatabaseHas('projects', ['title' => 'New Project']);
    }

    public function test_manager_cannot_create_project(): void
    {
        $manager = User::factory()->manager()->create();

        $response = $this->actingAs($manager)
            ->postJson('/api/projects', [
                'title'      => 'Unauthorized Project',
                'start_date' => '2024-01-01',
                'end_date'   => '2024-06-30',
            ]);

        $response->assertStatus(403);
    }

    public function test_regular_user_cannot_create_project(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/projects', [
                'title'      => 'Unauthorized Project',
                'start_date' => '2024-01-01',
                'end_date'   => '2024-06-30',
            ]);

        $response->assertStatus(403);
    }

    // ── Update Project (Admin Only) ────────────────────────

    public function test_admin_can_update_project(): void
    {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create(['created_by' => $admin->id]);

        $response = $this->actingAs($admin)
            ->putJson("/api/projects/{$project->id}", [
                'title' => 'Updated Title',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.title', 'Updated Title');
    }

    // ── Delete Project (Admin Only) ────────────────────────

    public function test_admin_can_delete_project(): void
    {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create(['created_by' => $admin->id]);

        $response = $this->actingAs($admin)
            ->deleteJson("/api/projects/{$project->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    // ── Validation Tests ───────────────────────────────────

    public function test_project_creation_fails_with_invalid_dates(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)
            ->postJson('/api/projects', [
                'title'      => 'Test Project',
                'start_date' => '2024-06-30',
                'end_date'   => '2024-01-01', // end before start
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['end_date']);
    }
}
