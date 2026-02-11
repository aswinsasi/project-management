<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    // ── Add Comment ────────────────────────────────────────

    public function test_authenticated_user_can_add_comment(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create();

        $response = $this->actingAs($user)
            ->postJson("/api/tasks/{$task->id}/comments", [
                'body' => 'This is a test comment.',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.body', 'This is a test comment.');

        $this->assertDatabaseHas('comments', [
            'body'    => 'This is a test comment.',
            'user_id' => $user->id,
            'task_id' => $task->id,
        ]);
    }

    public function test_comment_requires_body(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create();

        $response = $this->actingAs($user)
            ->postJson("/api/tasks/{$task->id}/comments", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['body']);
    }

    // ── List Comments ──────────────────────────────────────

    public function test_can_list_task_comments(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create();
        Comment::factory()->count(5)->create(['task_id' => $task->id]);

        $response = $this->actingAs($user)
            ->getJson("/api/tasks/{$task->id}/comments");

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data');
    }

    public function test_unauthenticated_user_cannot_add_comment(): void
    {
        $task = Task::factory()->create();

        $response = $this->postJson("/api/tasks/{$task->id}/comments", [
            'body' => 'Unauthorized comment.',
        ]);

        $response->assertStatus(401);
    }
}
