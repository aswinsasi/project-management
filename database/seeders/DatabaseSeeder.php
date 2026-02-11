<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create users by role as specified: 3 admins, 3 managers, 5 users
        $admins = User::factory()->count(3)->admin()->create();
        $managers = User::factory()->count(3)->manager()->create();
        $users = User::factory()->count(5)->create(); // role defaults to 'user'

        // Merge all users for assignment
        $allUsers = $admins->merge($managers)->merge($users);

        // Create 5 projects, each owned by a random admin
        $projects = Project::factory()->count(5)->create([
            'created_by' => fn () => $admins->random()->id,
        ]);

        // Create 10 tasks, spread across projects and assigned to random users
        $tasks = Task::factory()->count(10)->create([
            'project_id' => fn () => $projects->random()->id,
            'assigned_to' => fn () => $allUsers->random()->id,
        ]);

        // Create 10 comments on random tasks by random users
        Comment::factory()->count(10)->create([
            'task_id' => fn () => $tasks->random()->id,
            'user_id' => fn () => $allUsers->random()->id,
        ]);
    }
}
