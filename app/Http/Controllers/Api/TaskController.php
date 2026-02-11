<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use App\Services\TaskAssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function __construct(
        private TaskAssignmentService $taskAssignmentService
    ) {}

    /**
     * GET /api/projects/{project}/tasks
     *
     * Lists all tasks for a given project. Supports filtering by
     * ?status=pending and ?search=keyword via CommonQueryScopes trait.
     */
    public function index(Request $request, Project $project): JsonResponse
    {
        $query = $project->tasks()->with('assignee');

        if ($request->has('status')) {
            $query->filterByStatus($request->status);
        }

        if ($request->has('search')) {
            $query->searchByTitle($request->search);
        }

        $tasks = $query->latest()->paginate(15);

        return response()->json([
            'data' => TaskResource::collection($tasks),
            'meta' => [
                'current_page' => $tasks->currentPage(),
                'last_page'    => $tasks->lastPage(),
                'total'        => $tasks->total(),
            ],
        ]);
    }

    /**
     * GET /api/tasks/{task}
     */
    public function show(Task $task): JsonResponse
    {
        $task->load(['project', 'assignee', 'comments.user']);

        return response()->json([
            'data' => new TaskResource($task),
        ]);
    }

    /**
     * POST /api/projects/{project}/tasks (manager only - via middleware)
     *
     * Creates a task using the TaskAssignmentService which handles
     * validation and sends a notification to the assigned user.
     */
    public function store(StoreTaskRequest $request, Project $project): JsonResponse
    {
        $task = $this->taskAssignmentService->assignTask(
            $project,
            $request->validated()
        );

        return response()->json([
            'message' => 'Task created and assigned successfully.',
            'data'    => new TaskResource($task->load('assignee')),
        ], 201);
    }

    /**
     * PUT /api/tasks/{task} (manager or assigned user - via UpdateTaskRequest authorize())
     */
    public function update(UpdateTaskRequest $request, Task $task): JsonResponse
    {
        $oldAssignee = $task->assigned_to;
        $task->update($request->validated());

        // If assignee changed, send notification to new user
        if ($request->has('assigned_to') && $request->assigned_to != $oldAssignee) {
            $this->taskAssignmentService->notifyAssignee($task->fresh());
        }

        return response()->json([
            'message' => 'Task updated successfully.',
            'data'    => new TaskResource($task->fresh(['project', 'assignee'])),
        ]);
    }

    /**
     * DELETE /api/tasks/{task} (manager only - via middleware)
     */
    public function destroy(Task $task): JsonResponse
    {
        $task->delete();

        return response()->json([
            'message' => 'Task deleted successfully.',
        ]);
    }
}
